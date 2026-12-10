"""Construit traversee.glb dans Blender (4.2+) : un maillage par calque de layers_refuge.py.

    blender --background --factory-startup --python build_layers_blender.py -- calques/ traversee.glb 13.0 6.161

Arguments : dossier des calques (layers.json, layers.npz, <nom>.png), GLB de sortie,
focale réelle et largeur de capteur couverte par la photo, en mm.

Chaque sommet est posé sur le rayon de la caméra de la photo qui passe par son pixel, à la
profondeur de son calque : depuis l'origine, l'empilement redonne la photo. Les UV sont
calculées directement (pixel du sommet dans la boîte du calque) : pas besoin de projeter.
Les objets s'appellent L<ordre>_<nom> ; hero-3d.js en tire l'ordre de rendu.
"""
import json
import sys
from pathlib import Path

import bpy
import numpy as np

args = sys.argv[sys.argv.index('--') + 1:]
folder, out = Path(args[0]), args[1]
LENS, SENSOR_W = float(args[2]), float(args[3])
D = 34.7                                 # distance de base, comme pour les autres modèles

meta = json.loads((folder / 'layers.json').read_text())
IMG_W, IMG_H = meta['image']
data = np.load(folder / 'layers.npz')
w = SENSOR_W / LENS                      # largeur du plan image à distance 1
h = w * IMG_H / IMG_W

bpy.ops.wm.read_homefile(use_empty=True)
scn = bpy.context.scene
objs = []
for layer in meta['layers']:
    name, (u0, v0, u1, v1) = layer['name'], layer['box']
    depth, keep = data[f'{name}_depth'], data[f'{name}_keep']
    NY, NX = keep.shape
    ki, kj = np.nonzero(keep)
    used = np.zeros((NY + 1, NX + 1), bool)
    for di in (0, 1):
        for dj in (0, 1):
            used[ki + di, kj + dj] = True
    idx = -np.ones((NY + 1, NX + 1), dtype=np.int64)
    vi, vj = np.nonzero(used)
    idx[vi, vj] = np.arange(len(vi))
    u, v = vj / NX, vi / NY
    d = D * depth[vi, vj]
    verts = np.stack([(u - 0.5) * w * d, d, (0.5 - v) * h * d], 1)
    faces = np.stack([idx[ki, kj], idx[ki + 1, kj], idx[ki + 1, kj + 1], idx[ki, kj + 1]], 1)

    me = bpy.data.meshes.new(name)
    me.from_pydata(verts.tolist(), [], faces.tolist())
    me.update()
    ob = bpy.data.objects.new(f"L{layer['order']}_{name}", me)
    scn.collection.objects.link(ob)

    # UV : position du sommet dans la boîte du calque (v de Blender vers le haut)
    s = np.clip((u - u0) / (u1 - u0), 0, 1)
    t = np.clip(1 - (v - v0) / (v1 - v0), 0, 1)
    uv = me.uv_layers.new(name='UVMap')
    loop_v = np.empty(len(me.loops), dtype=np.int64)
    me.loops.foreach_get('vertex_index', loop_v)
    uv.data.foreach_set('uv', np.stack([s[loop_v], t[loop_v]], 1).ravel())

    img = bpy.data.images.load(str(folder / layer['png']))
    img.colorspace_settings.name = 'sRGB'
    mat = bpy.data.materials.new(name)
    mat.use_nodes = True
    nt = mat.node_tree
    bsdf = next(n for n in nt.nodes if n.type == 'BSDF_PRINCIPLED')
    tex = nt.nodes.new('ShaderNodeTexImage')
    tex.image, tex.extension = img, 'EXTEND'
    bsdf.inputs['Base Color'].default_value = (0, 0, 0, 1)
    bsdf.inputs['Roughness'].default_value = 1.0
    bsdf.inputs['Emission Strength'].default_value = 1.0
    nt.links.new(tex.outputs['Color'], bsdf.inputs['Emission Color'])
    nt.links.new(tex.outputs['Alpha'], bsdf.inputs['Alpha'])
    me.materials.append(mat)
    objs.append(ob)
    print(name, 'triangles', 2 * len(faces))

for o in scn.objects:
    o.select_set(o in objs)
bpy.ops.export_scene.gltf(
    filepath=out, export_format='GLB', use_selection=True, export_yup=True, export_apply=True,
    export_texcoords=True, export_normals=False, export_materials='EXPORT',
    export_image_format='WEBP', export_image_quality=80,
    export_cameras=False, export_lights=False,
    export_draco_mesh_compression_enable=True, export_draco_mesh_compression_level=7,
    export_draco_position_quantization=14, export_draco_texcoord_quantization=12,
)
