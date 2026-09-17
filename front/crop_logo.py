"""Use the clean en-ver-10-logo.png to generate a square Tauri icon source."""
from PIL import Image

src = Image.open('public/en-ver-10-logo.png').convert('RGBA')
w, h = src.size
print(f'Source: {w}x{h}')

# Crop bounding box (trim whitespace)
bbox = src.getbbox()
if bbox:
    src = src.crop(bbox)

cw, ch = src.size
# Make square: pad shorter dimension with white background
size = max(cw, ch)
sq = Image.new('RGBA', (size, size), (255, 255, 255, 255))
x = (size - cw) // 2
y = (size - ch) // 2
sq.paste(src, (x, y))

# Scale to 1024x1024 for tauri icon source
sq = sq.resize((1024, 1024), Image.LANCZOS)
sq.save('src-tauri/icons/source.png')
print(f'Saved source.png: {sq.size}')
