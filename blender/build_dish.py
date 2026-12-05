"""
Halden — procedural plated dish for the WebGL "hearth" scene.

Builds a dark reactive-glaze stoneware plate, a beurre-blanc pool with herb-oil drops,
three seared scallops, microgreens and petals, then exports a compact GLB (vertex colours
carry the sear and glaze variation) and renders a still used as the poster / reduced-motion fallback.

Run:
  blender --background --factory-startup --python blender/build_dish.py -- out.glb poster.jpg
"""
import math
import random
import sys

import bpy
import bmesh
from mathutils import Vector, noise

argv = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else []
OUT_GLB = argv[0] if argv else "dish.glb"
OUT_JPG = argv[1] if len(argv) > 1 else ""

random.seed(7)
bpy.ops.wm.read_factory_settings(use_empty=True)
scene = bpy.context.scene


# ---------------------------------------------------------------- helpers
def material(name, color=(1, 1, 1, 1), rough=0.5, metal=0.0, use_vcol=False, coat=0.0):
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    nt = m.node_tree
    bsdf = nt.nodes["Principled BSDF"]
    bsdf.inputs["Base Color"].default_value = color
    bsdf.inputs["Roughness"].default_value = rough
    bsdf.inputs["Metallic"].default_value = metal
    if coat and "Coat Weight" in bsdf.inputs:
        bsdf.inputs["Coat Weight"].default_value = coat
    if use_vcol:
        va = nt.nodes.new("ShaderNodeVertexColor")
        va.layer_name = "Col"
        nt.links.new(va.outputs["Color"], bsdf.inputs["Base Color"])
    return m


def new_obj(name, bm, mat, smooth=True):
    me = bpy.data.meshes.new(name)
    bm.to_mesh(me)
    bm.free()
    if smooth:
        for p in me.polygons:
            p.use_smooth = True
    ob = bpy.data.objects.new(name, me)
    scene.collection.objects.link(ob)
    ob.data.materials.append(mat)
    return ob


def paint(ob, fn):
    """Per-loop vertex colour from fn(vertex_co, normal) -> (r,g,b)."""
    me = ob.data
    if "Col" not in me.color_attributes:
        me.color_attributes.new("Col", "BYTE_COLOR", "CORNER")
    attr = me.color_attributes["Col"]
    for poly in me.polygons:
        for li in poly.loop_indices:
            v = me.vertices[me.loops[li].vertex_index]
            r, g, b = fn(v.co, v.normal)
            attr.data[li].color = (r, g, b, 1.0)
    me.color_attributes.active_color = attr


def lerp(a, b, t):
    return tuple(a[i] + (b[i] - a[i]) * t for i in range(3))


# ---------------------------------------------------------------- plate (lathe)
profile = [  # (radius, height) from the centre of the top surface, round the rim, back under the foot
    (0.000, 0.0120), (0.060, 0.0120), (0.078, 0.0128), (0.090, 0.0165), (0.104, 0.0215),
    (0.126, 0.0262), (0.137, 0.0282), (0.1420, 0.0270), (0.1432, 0.0240), (0.1400, 0.0215),
    (0.126, 0.0175), (0.100, 0.0100), (0.084, 0.0040), (0.076, 0.0000), (0.064, 0.0000),
    (0.060, 0.0040), (0.000, 0.0040),
]
bm = bmesh.new()
seg = 128
rings = []
for i in range(seg):
    a = i / seg * math.tau
    ring = []
    for (r, z) in profile:
        # hand-thrown wobble on the outer half only
        wob = 1.0
        if r > 0.09:
            wob += 0.012 * noise.noise(Vector((math.cos(a) * 2.2, math.sin(a) * 2.2, 0.3)))
        ring.append(bm.verts.new((math.cos(a) * r * wob, math.sin(a) * r * wob, z + (0.0012 * math.sin(a * 3) if r > 0.12 else 0))))
    rings.append(ring)
for i in range(seg):
    a, b = rings[i], rings[(i + 1) % seg]
    for j in range(len(profile) - 1):
        if profile[j][0] == 0 and profile[j + 1][0] == 0:
            continue
        verts = [a[j], b[j], b[j + 1], a[j + 1]]
        try:
            bm.faces.new(verts)
        except ValueError:
            pass
bmesh.ops.remove_doubles(bm, verts=bm.verts, dist=1e-6)
bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
plate = new_obj("Plate", bm, material("Stoneware", rough=0.62, use_vcol=True, coat=0.12))
glaze_dark = (0.016, 0.015, 0.014)
glaze_edge = (0.33, 0.27, 0.20)


def plate_col(co, n):
    r = math.hypot(co.x, co.y)
    t = max(0.0, min(1.0, (r - 0.118) / 0.026)) ** 1.6       # glaze breaks to clay at the rim
    sp = noise.noise(co * 160.0)
    base = lerp(glaze_dark, (0.035, 0.032, 0.03), 0.5 + 0.5 * sp)
    if co.z < 0.006:  # unglazed foot
        return (0.30, 0.25, 0.20)
    return lerp(base, glaze_edge, t * (0.75 + 0.25 * sp))


paint(plate, plate_col)
mod = plate.modifiers.new("sub", "SUBSURF")
mod.levels = 1
mod.render_levels = 2

# ---------------------------------------------------------------- beurre-blanc pool
bm = bmesh.new()
centre = bm.verts.new((0, 0, 0.0124))
outer, n = [], 72
for i in range(n):
    a = i / n * math.tau
    rr = 0.058 * (1 + 0.16 * noise.noise(Vector((math.cos(a) * 1.4, math.sin(a) * 1.4, 4.2))) + 0.05 * math.sin(a * 5))
    outer.append(bm.verts.new((math.cos(a) * rr + 0.004, math.sin(a) * rr - 0.003, 0.0121)))
mid = [bm.verts.new((v.co.x * 0.6, v.co.y * 0.6, 0.0135)) for v in outer]
for i in range(n):
    j = (i + 1) % n
    bm.faces.new((centre, mid[i], mid[j]))
    bm.faces.new((mid[i], outer[i], outer[j], mid[j]))
sauce = new_obj("Sauce", bm, material("BeurreBlanc", (0.93, 0.83, 0.60, 1), rough=0.12, coat=0.6))

oil = material("HerbOil", (0.16, 0.42, 0.07, 1), rough=0.05, coat=1.0)
for i in range(11):
    a = random.random() * math.tau
    rr = 0.022 + random.random() * 0.03
    s = 0.0018 + random.random() * 0.0032
    bpy.ops.mesh.primitive_uv_sphere_add(segments=16, ring_count=8, radius=1, location=(math.cos(a) * rr, math.sin(a) * rr, 0.0137))
    d = bpy.context.active_object
    d.name = f"Oil.{i:02d}"
    d.scale = (s, s * (0.8 + random.random() * 0.4), s * 0.22)
    d.data.materials.append(oil)
    bpy.ops.object.shade_smooth()

# ---------------------------------------------------------------- scallops
sear_dark = (0.20, 0.08, 0.025)
sear_gold = (0.72, 0.40, 0.11)
flesh = (0.96, 0.90, 0.80)
scallop_mat = material("Scallop", rough=0.38, use_vcol=True, coat=0.25)
spots = [(-0.020, 0.016, 0.0), (0.024, 0.012, 1.9), (0.001, -0.024, 3.8)]
for k, (x, y, rot) in enumerate(spots):
    bm = bmesh.new()
    top_z, bot_z, R = 0.0095, -0.0095, 0.0215
    prof = [(0, top_z + 0.0012), (0.010, top_z + 0.0008), (0.016, top_z), (0.0195, top_z - 0.0018), (R, top_z - 0.0045),
            (R * 1.01, 0.0), (R, bot_z + 0.004), (0.0195, bot_z + 0.0012), (0.015, bot_z), (0, bot_z)]
    sg = 40
    rr_ = []
    for i in range(sg):
        a = i / sg * math.tau
        w = 1 + 0.045 * noise.noise(Vector((math.cos(a) * 1.7 + k, math.sin(a) * 1.7, k * 0.7)))
        rr_.append([bm.verts.new((math.cos(a) * r * w, math.sin(a) * r * w, z)) for (r, z) in prof])
    for i in range(sg):
        a_, b_ = rr_[i], rr_[(i + 1) % sg]
        for j in range(len(prof) - 1):
            try:
                bm.faces.new((a_[j], b_[j], b_[j + 1], a_[j + 1]))
            except ValueError:
                pass
    bmesh.ops.remove_doubles(bm, verts=bm.verts, dist=1e-7)
    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    sc = new_obj(f"Scallop.{k}", bm, scallop_mat)
    sc.location = (x, y, 0.0125 + 0.0095)
    sc.rotation_euler.z = rot

    def scol(co, nrm, k=k):
        top = max(0.0, min(1.0, (co.z - 0.0058) / 0.0030))
        nz = 0.5 + 0.5 * noise.noise(co * 220 + Vector((k * 3.1, 0, 0)))
        sear = lerp(sear_dark, sear_gold, nz ** 0.9)
        side = lerp(flesh, (0.88, 0.80, 0.68), 0.5 + 0.5 * noise.noise(co * 90))
        if co.z < -0.0075:  # bottom also seared lightly
            return lerp(side, sear_gold, 0.6)
        return lerp(side, sear, top)

    paint(sc, scol)
    sm = sc.modifiers.new("sub", "SUBSURF")
    sm.levels = 1

# ---------------------------------------------------------------- microgreens + petals
leaf_mat = material("Leaf", (0.20, 0.46, 0.10, 1), rough=0.45)
leaf_mat.use_backface_culling = False
stem_mat = material("Stem", (0.62, 0.72, 0.42, 1), rough=0.5)
petal_v = material("PetalViolet", (0.40, 0.16, 0.55, 1), rough=0.5)
petal_o = material("PetalMarigold", (0.95, 0.52, 0.08, 1), rough=0.5)
for m in (petal_v, petal_o):
    m.use_backface_culling = False


def leaf(loc, yaw, pitch, size, mat):
    bm = bmesh.new()
    pts = []
    n = 10
    for i in range(n + 1):  # teardrop outline
        t = i / n
        w = math.sin(math.pi * t) * (0.55 if t < 0.5 else 0.45) * size
        pts.append((t * size, w))
    vs_top = [bm.verts.new((x, y, 0.0006 * math.sin(math.pi * x / size))) for x, y in pts]
    vs_bot = [bm.verts.new((x, -y, 0.0006 * math.sin(math.pi * x / size))) for x, y in pts[1:-1]]
    ring = vs_top + list(reversed(vs_bot))
    bm.faces.new(ring)
    bmesh.ops.triangulate(bm, faces=bm.faces)
    ob = new_obj("Leaf", bm, mat)
    ob.location = loc
    ob.rotation_euler = (0, -pitch, yaw)
    return ob


for k, (x, y, rot) in enumerate(spots):
    top = 0.0125 + 0.0095 + 0.0105
    for s in range(3):
        a = random.random() * math.tau
        base = Vector((x + math.cos(a) * 0.006, y + math.sin(a) * 0.006, top))
        h = 0.006 + random.random() * 0.006
        bpy.ops.mesh.primitive_cylinder_add(vertices=6, radius=0.0005, depth=h, location=base + Vector((0, 0, h / 2)))
        st = bpy.context.active_object
        st.name = "Stem"
        st.rotation_euler = (random.uniform(-0.35, 0.35), random.uniform(-0.35, 0.35), 0)
        st.data.materials.append(stem_mat)
        tip = base + Vector((0, 0, h))
        yaw = random.random() * math.tau
        leaf(tip, yaw, random.uniform(0.25, 0.6), 0.0055 + random.random() * 0.0025, leaf_mat)
        leaf(tip, yaw + math.pi, random.uniform(0.25, 0.6), 0.0055 + random.random() * 0.0025, leaf_mat)
    pm = petal_v if k != 1 else petal_o
    for p in range(5):
        a = p / 5 * math.tau + random.random() * 0.3
        leaf(Vector((x + 0.004, y - 0.002, top + 0.001)), a, -0.18, 0.0045, pm)

# scattered leaves and petals on the sauce
for i in range(7):
    a = random.random() * math.tau
    rr = 0.035 + random.random() * 0.022
    leaf(Vector((math.cos(a) * rr, math.sin(a) * rr, 0.0142)), random.random() * math.tau, random.uniform(-0.1, 0.1), 0.005 + random.random() * 0.003, leaf_mat if i % 3 else petal_v)

# brown-butter crumb
crumb = material("Crumb", (0.36, 0.20, 0.07, 1), rough=0.8)
for i in range(26):
    a = random.random() * math.tau
    rr = 0.012 + random.random() * 0.045
    s = 0.0012 + random.random() * 0.0016
    bpy.ops.mesh.primitive_ico_sphere_add(subdivisions=1, radius=s, location=(math.cos(a) * rr, math.sin(a) * rr, 0.0138))
    c = bpy.context.active_object
    c.name = "Crumb"
    c.rotation_euler = (random.random() * 3, random.random() * 3, random.random() * 3)
    c.data.materials.append(crumb)

# ---------------------------------------------------------------- export GLB
for ob in scene.objects:
    ob.select_set(ob.type == "MESH")
bpy.context.view_layer.objects.active = plate
export_kwargs = dict(filepath=OUT_GLB, export_format="GLB", use_selection=True, export_apply=True, export_yup=True)
for extra in ({"export_vertex_color": "ACTIVE"}, {"export_colors": True}, {}):
    try:
        bpy.ops.export_scene.gltf(**export_kwargs, **extra)
        print("exported", OUT_GLB, extra)
        break
    except TypeError as e:
        print("retry export:", e)

# ---------------------------------------------------------------- poster render
if OUT_JPG:
    world = bpy.data.worlds.new("W")
    scene.world = world
    world.use_nodes = True
    world.node_tree.nodes["Background"].inputs["Color"].default_value = (0.012, 0.010, 0.009, 1)
    world.node_tree.nodes["Background"].inputs["Strength"].default_value = 0.4

    # dark tabletop
    bpy.ops.mesh.primitive_plane_add(size=2, location=(0, 0, 0))
    tbl = bpy.context.active_object
    tbl.data.materials.append(material("Table", (0.025, 0.020, 0.017, 1), rough=0.7))

    def area(name, loc, energy, color, size):
        L = bpy.data.lights.new(name, "AREA")
        L.energy = energy
        L.color = color
        L.size = size
        ob = bpy.data.objects.new(name, L)
        scene.collection.objects.link(ob)
        ob.location = loc
        d = Vector((0, 0, 0.02)) - Vector(loc)
        ob.rotation_euler = d.to_track_quat("-Z", "Y").to_euler()

    area("Key", (0.35, -0.25, 0.42), 2.2, (1.0, 0.72, 0.45), 0.25)     # hearth-warm key
    area("Rim", (-0.30, 0.35, 0.25), 1.6, (1.0, 0.55, 0.30), 0.15)
    area("Fill", (-0.25, -0.45, 0.5), 0.35, (0.75, 0.82, 1.0), 0.6)

    cam_data = bpy.data.cameras.new("Cam")
    cam_data.lens = 82
    cam = bpy.data.objects.new("Cam", cam_data)
    scene.collection.objects.link(cam)
    cam.location = (0.0, -0.42, 0.34)
    cam.rotation_euler = (Vector((0, 0, 0.012)) - cam.location).to_track_quat("-Z", "Y").to_euler()
    cam_data.dof.use_dof = True
    cam_data.dof.focus_distance = (cam.location - Vector((0, 0, 0.02))).length
    cam_data.dof.aperture_fstop = 2.8
    scene.camera = cam

    try:
        scene.render.engine = "CYCLES"
        scene.cycles.samples = 96
        scene.cycles.use_denoising = True
        scene.cycles.device = "CPU"
    except Exception:
        scene.render.engine = "BLENDER_EEVEE_NEXT"
    scene.render.resolution_x = 1600
    scene.render.resolution_y = 1000
    scene.view_settings.view_transform = "AgX"
    scene.view_settings.look = "AgX - Punchy" if "AgX - Punchy" in [i.identifier for i in scene.view_settings.bl_rna.properties["look"].enum_items] else "None"
    scene.render.image_settings.file_format = "JPEG"
    scene.render.image_settings.quality = 82
    scene.render.filepath = OUT_JPG
    bpy.ops.render.render(write_still=True)
    print("rendered", OUT_JPG)
