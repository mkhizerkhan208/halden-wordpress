/**
 * Halden — the WebGL moment.
 * The signature dish (modelled procedurally in Blender, see /blender/build_dish.py) rendered live:
 * a flickering hearth key light, rising steam and sparks (GPU point sprites), soft shadows and gentle bloom.
 * Scroll drives a slow camera descent around the plate; dragging turns it. Pauses off-screen and in hidden tabs.
 * prefers-reduced-motion or no WebGL → the Blender still stays in place.
 */
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';
import { OutputPass } from 'three/addons/postprocessing/OutputPass.js';

const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const clamp = (v, a, b) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

function webglOK() {
	try {
		const c = document.createElement('canvas');
		return !!(window.WebGL2RenderingContext && c.getContext('webgl2'));
	} catch (e) {
		return false;
	}
}

/* Soft round particle sprites with a per-particle life cycle, all on the GPU. */
function makeParticles({ count, color, size, additive, area, rise, spread, life, opacity }) {
	const geo = new THREE.BufferGeometry();
	const seed = new Float32Array(count * 4);
	for (let i = 0; i < count; i++) {
		seed.set([Math.random(), Math.random(), Math.random(), Math.random()], i * 4);
	}
	geo.setAttribute('position', new THREE.BufferAttribute(new Float32Array(count * 3), 3));
	geo.setAttribute('aSeed', new THREE.BufferAttribute(seed, 4));
	const mat = new THREE.ShaderMaterial({
		transparent: true,
		depthWrite: false,
		blending: additive ? THREE.AdditiveBlending : THREE.NormalBlending,
		uniforms: {
			uTime: { value: 0 },
			uColor: { value: new THREE.Color(color) },
			uSize: { value: size },
			uArea: { value: new THREE.Vector3(...area) },
			uRise: { value: rise },
			uSpread: { value: spread },
			uLife: { value: life },
			uOpacity: { value: opacity },
			uBoost: { value: 1 },
			uPixel: { value: Math.min(2, devicePixelRatio || 1) },
		},
		vertexShader: /* glsl */ `
			attribute vec4 aSeed;
			uniform float uTime, uSize, uRise, uSpread, uLife, uPixel, uBoost;
			uniform vec3 uArea;
			varying float vA;
			void main() {
				float t = fract(uTime / uLife + aSeed.w);
				vec3 p = vec3((aSeed.x - .5) * uArea.x, 0., (aSeed.y - .5) * uArea.z);
				p.y = t * uRise;
				float sw = sin(uTime * (.6 + aSeed.z) + aSeed.x * 12.) * uSpread * t;
				p.x += sw + (aSeed.x - .5) * uSpread * t * 2.;
				p.z += cos(uTime * (.5 + aSeed.y) + aSeed.z * 9.) * uSpread * t;
				vec4 mv = modelViewMatrix * vec4(p, 1.);
				gl_Position = projectionMatrix * mv;
				gl_PointSize = uSize * (0.35 + t * 1.4) * uPixel * (10. / -mv.z);
				vA = smoothstep(0., .15, t) * (1. - smoothstep(.55, 1., t)) * uBoost;
			}`,
		fragmentShader: /* glsl */ `
			uniform vec3 uColor;
			uniform float uOpacity;
			varying float vA;
			void main() {
				vec2 c = gl_PointCoord - .5;
				float d = length(c);
				float a = smoothstep(.5, 0., d);
				gl_FragColor = vec4(uColor, a * a * vA * uOpacity);
			}`,
	});
	const pts = new THREE.Points(geo, mat);
	pts.frustumCulled = false;
	return pts;
}

function init(section) {
	const canvas = section.querySelector('.h-hearth__canvas');
	const steps = [...section.querySelectorAll('.h-hearth__step')];
	const bar = section.querySelector('.h-hearth__progress i');
	const small = innerWidth < 760;

	const renderer = new THREE.WebGLRenderer({ canvas, antialias: !small, powerPreference: 'high-performance' });
	renderer.setPixelRatio(Math.min(devicePixelRatio || 1, small ? 1.5 : 1.75));
	renderer.outputColorSpace = THREE.SRGBColorSpace;
	renderer.toneMapping = THREE.ACESFilmicToneMapping;
	renderer.toneMappingExposure = 1.05;
	renderer.shadowMap.enabled = true;
	renderer.shadowMap.type = THREE.PCFSoftShadowMap;
	renderer.setClearColor(0x0f0d0b, 1);

	const scene = new THREE.Scene();
	scene.fog = new THREE.Fog(0x0f0d0b, 9, 22);
	const pmrem = new THREE.PMREMGenerator(renderer);
	scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
	scene.environmentIntensity = 0.22;

	const camera = new THREE.PerspectiveCamera(30, 1, 0.1, 60);
	const target = new THREE.Vector3(0, 0.18, 0);

	// Lights: hearth key (warm, flickers), cool rim, low fill.
	const key = new THREE.SpotLight(0xffa261, 90, 18, Math.PI / 5, 0.65, 1.6);
	key.position.set(3.6, 4.4, 2.2);
	key.target.position.copy(target);
	key.castShadow = true;
	key.shadow.mapSize.set(small ? 1024 : 2048, small ? 1024 : 2048);
	key.shadow.bias = -0.0004;
	key.shadow.radius = 6;
	scene.add(key, key.target);
	const rim = new THREE.DirectionalLight(0x9fb4ff, 0.35);
	rim.position.set(-4, 2.5, -3);
	scene.add(rim);
	scene.add(new THREE.HemisphereLight(0x3a2a20, 0x050403, 0.5));
	const glow = new THREE.PointLight(0xff6a2a, 6, 7, 2); // ember bounce from below-left
	glow.position.set(-2.4, 0.5, 1.6);
	scene.add(glow);

	// Table.
	const table = new THREE.Mesh(
		new THREE.CircleGeometry(14, 64),
		new THREE.MeshStandardMaterial({ color: 0x1a1410, roughness: 0.82, metalness: 0 })
	);
	table.rotation.x = -Math.PI / 2;
	table.receiveShadow = true;
	scene.add(table);

	const dish = new THREE.Group();
	scene.add(dish);

	const steam = makeParticles({ count: small ? 70 : 140, color: 0xf6e6d2, size: 26, additive: false, area: [1.0, 0, 1.0], rise: 2.6, spread: 0.45, life: 6.5, opacity: 0.11 });
	steam.position.set(0, 0.42, 0);
	scene.add(steam);
	const sparks = makeParticles({ count: small ? 40 : 90, color: 0xff8a3d, size: 2.2, additive: true, area: [9, 0, 6], rise: 5.5, spread: 0.6, life: 7, opacity: 0.9 });
	sparks.position.set(-1.5, -0.2, -2.5);
	scene.add(sparks);

	// Post: gentle bloom on speculars and sparks.
	const composer = new EffectComposer(renderer);
	composer.addPass(new RenderPass(scene, camera));
	const bloom = new UnrealBloomPass(new THREE.Vector2(256, 256), 0.32, 0.6, 0.82);
	composer.addPass(bloom);
	composer.addPass(new OutputPass());

	// Size + framing (dish sits right of the copy on wide screens, centred lower on narrow ones).
	let W = 1, H = 1;
	const resize = () => {
		W = canvas.clientWidth || innerWidth;
		H = canvas.clientHeight || innerHeight;
		renderer.setSize(W, H, false);
		composer.setSize(W, H);
		camera.aspect = W / H;
		const wide = W > 1100;
		camera.fov = wide ? 30 : 38;
		if (wide) camera.setViewOffset(W, H, -W * 0.14, 0, W, H);
		else camera.setViewOffset(W, H, 0, -H * 0.06, W, H);
		camera.updateProjectionMatrix();
	};
	resize();
	addEventListener('resize', resize);

	// Scroll + drag.
	let prog = 0, progS = 0, yaw = 0, yawS = 0, drag = null, visible = false, ready = false;
	const readScroll = () => {
		const r = section.getBoundingClientRect();
		prog = clamp(-r.top / Math.max(1, section.offsetHeight - innerHeight), 0, 1);
	};
	addEventListener('scroll', readScroll, { passive: true });
	readScroll();
	canvas.addEventListener('pointerdown', (e) => { drag = { x: e.clientX, yaw }; canvas.setPointerCapture(e.pointerId); canvas.style.cursor = 'grabbing'; });
	canvas.addEventListener('pointermove', (e) => { if (drag) yaw = drag.yaw + (e.clientX - drag.x) * 0.006; });
	const endDrag = () => { drag = null; canvas.style.cursor = 'grab'; };
	canvas.addEventListener('pointerup', endDrag);
	canvas.addEventListener('pointercancel', endDrag);
	canvas.style.cursor = 'grab';
	// The canvas sits under the copy; let it receive drags only where nothing else is.
	section.querySelector('.h-hearth__stage').style.pointerEvents = 'auto';

	new IntersectionObserver(([e]) => { visible = e.isIntersecting; }, { rootMargin: '100px' }).observe(section);

	// Load the Blender model.
	new GLTFLoader().load(
		section.dataset.hHearth,
		(gltf) => {
			const root = gltf.scene;
			root.scale.setScalar(10);
			root.traverse((o) => {
				if (!o.isMesh) return;
				o.castShadow = true;
				o.receiveShadow = true;
				const m = o.material;
				if (m && /BeurreBlanc|HerbOil/.test(m.name)) { m.roughness = Math.min(m.roughness, 0.12); m.envMapIntensity = 1.6; }
				if (m && /Leaf|Petal/.test(m.name)) m.side = THREE.DoubleSide;
			});
			dish.add(root);
			ready = true;
		},
		undefined,
		() => { /* keep the poster */ }
	);

	const clock = new THREE.Clock();
	let stepIndex = -1, shown = false;
	const tmp = new THREE.Vector3();
	const frame = () => {
		requestAnimationFrame(frame);
		if (!visible || document.hidden || !ready) return;
		const t = clock.getElapsedTime();
		progS += (prog - progS) * 0.07;
		yawS += (yaw - yawS) * 0.08;
		const p = ease(progS);

		// Camera: from a high, wide look down to a low, intimate angle while circling the plate.
		const radius = lerp(7.6, 3.1, p);
		const elev = lerp(1.05, 0.42, p);
		const az = lerp(-0.75, 1.25, progS) + yawS + Math.sin(t * 0.15) * 0.04;
		camera.position.set(Math.cos(az) * Math.cos(elev) * radius, Math.sin(elev) * radius + 0.18, Math.sin(az) * Math.cos(elev) * radius);
		tmp.copy(target);
		camera.lookAt(tmp);

		// Hearth flicker.
		const fl = 1 + 0.10 * Math.sin(t * 11.3) + 0.07 * Math.sin(t * 17.9 + 1.3) + 0.05 * Math.sin(t * 5.1);
		key.intensity = 90 * fl;
		glow.intensity = 6 * (0.8 + 0.4 * Math.sin(t * 9.7) * Math.sin(t * 3.1));
		dish.rotation.y = t * 0.05;

		// Steam swells in the last act ("served under smoke").
		steam.material.uniforms.uTime.value = t;
		steam.material.uniforms.uBoost.value = lerp(0.7, 1.9, clamp((progS - 0.55) / 0.35, 0, 1));
		sparks.material.uniforms.uTime.value = t;

		composer.render();
		if (!shown) { shown = true; section.classList.add('is-live'); }

		const s = progS < 0.34 ? 0 : progS < 0.67 ? 1 : 2;
		if (s !== stepIndex) { stepIndex = s; steps.forEach((el, i) => el.classList.toggle('is-on', i === s)); }
		if (bar) bar.style.height = (progS * 100).toFixed(1) + '%';
	};
	requestAnimationFrame(frame);
}

const boot = () => document.querySelectorAll('[data-h-hearth]').forEach((s) => {
	if (reduced || !webglOK()) return;
	// Start a little before the section arrives, so the model is ready when it does.
	const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { io.disconnect(); init(s); } }, { rootMargin: '600px' });
	io.observe(s);
});
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
