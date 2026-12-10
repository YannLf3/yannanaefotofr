"""Construit montagne.glb dans Blender (4.2+) à partir de la photo détourée et de la
carte de profondeur. À lancer dans un Blender ouvert sur une scène vide :

    blender --background --factory-startup --python build_blender.py -- montagne-detouree.png depth.npz montagne.glb
    blender --background --factory-startup --python build_blender.py -- brentei_10.jpg depth_refuge.npz refuge.glb 13.0 6.161

Les deux derniers arguments, facultatifs, sont la focale réelle et la largeur de capteur
utilisée, en mm (EXIF). Par défaut : ceux de XII-apostoli_9.jpg.

Étapes préalables (voir docs/JOURNAL.md) : sky.py, bleed.py, depth.py.

Projection caméra : chaque sommet est posé sur le rayon de la caméra qui passe par son
pixel, à la profondeur donnée par depth.npz. Vue depuis la caméra, la photo est donc
reproduite exactement ; ailleurs, les écarts de profondeur font la parallaxe.
"""
import math
import sys

import bpy
import numpy as np
from bpy_extras.object_utils import world_to_camera_view

args = sys.argv[sys.argv.index('--') + 1:]
png, npz, out = args[:3]

# Panasonic FZ300 : capteur 1/2,3" de 6,17 mm de large. Focale réelle et largeur de capteur
# réellement couverte par la photo recadrée (largeur en px / 4000 × 6,17).
LENS = float(args[3]) if len(args) > 3 else 21.4        # XII-apostoli_9.jpg : 21,4 mm
SENSOR_W = float(args[4]) if len(args) > 4 else 6.17    # 4000 px de large : capteur entier
D = 34.7                      # distance de base : le massif fait ~10 unités de large
TEX_W = 2560                  # texture web : assez pour un hero plein écran en DPR 1,5

img = bpy.data.images.load(png)
img.colorspace_settings.name = 'sRGB'
IMG_W, IMG_H = img.size        # photo recadrée par Lightroom

scn = bpy.context.scene
scn.render.resolution_x, scn.render.resolution_y = IMG_W, IMG_H
scn.render.resolution_percentage = 100

# Caméra de projection à l'origine, visée +Y (devient -Z dans glTF / three.js)
cam_data = bpy.data.cameras.new('ProjCam')
cam_data.sensor_fit = 'HORIZONTAL'
cam_data.sensor_width = SENSOR_W
cam_data.lens = LENS
cam = bpy.data.objects.new('ProjCam', cam_data)
scn.collection.objects.link(cam)
cam.rotation_euler = (math.radians(90), 0, 0)
scn.camera = cam

cam_data.show_background_images = True
bg = cam_data.background_images.new()
bg.image, bg.alpha, bg.display_depth = img, 0.6, 'FRONT'

# Maillage proxy : une grille, seules les cellules qui touchent du rocher sont gardées
z = np.load(npz)
depth, keep = z['depth'], z['keep']
NY, NX = keep.shape
w = SENSOR_W / LENS               # largeur du plan image à distance 1
h = w * IMG_H / IMG_W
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

me = bpy.data.meshes.new('Montagne')
me.from_pydata(verts.tolist(), [], faces.tolist())
me.update()
ob = bpy.data.objects.new('Montagne', me)
scn.collection.objects.link(ob)
me.shade_smooth()

# UV : position de chaque sommet dans l'image vue par la caméra. En --background, les
# matrices monde ne sont recalculées qu'à la mise à jour du view layer : sans elle, la
# caméra serait encore à sa rotation d'origine et les UV partiraient à l'infini.
bpy.context.view_layer.update()
uv = me.uv_layers.new(name='UVMap')
for loop in me.loops:
    p = world_to_camera_view(scn, cam, ob.matrix_world @ me.vertices[loop.vertex_index].co)
    uv.data[loop.index].uv = (p.x, p.y)

# Matériau « non éclairé » exprimable en glTF : base noire, photo en émission, alpha du détourage
mat = bpy.data.materials.new('Photo')
mat.use_nodes = True
nt = mat.node_tree
bsdf = next(n for n in nt.nodes if n.type == 'BSDF_PRINCIPLED')
tex = nt.nodes.new('ShaderNodeTexImage')
tex.image, tex.extension = img, 'CLIP'
bsdf.inputs['Base Color'].default_value = (0, 0, 0, 1)
bsdf.inputs['Roughness'].default_value = 1.0
bsdf.inputs['Emission Strength'].default_value = 1.0
nt.links.new(tex.outputs['Color'], bsdf.inputs['Emission Color'])
nt.links.new(tex.outputs['Alpha'], bsdf.inputs['Alpha'])
me.materials.append(mat)

img.scale(TEX_W, round(TEX_W * IMG_H / IMG_W))
for o in scn.objects:
    o.select_set(o == ob)
bpy.ops.export_scene.gltf(
    filepath=out, export_format='GLB', use_selection=True, export_yup=True, export_apply=True,
    export_texcoords=True, export_normals=False, export_materials='EXPORT',
    export_image_format='WEBP', export_image_quality=82,
    export_cameras=False, export_lights=False,
    export_draco_mesh_compression_enable=True, export_draco_mesh_compression_level=7,
    export_draco_position_quantization=14, export_draco_texcoord_quantization=12,
)
print('triangles', 2 * len(faces))
