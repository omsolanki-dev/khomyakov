import os
import re

directory = r"c:\xampp\htdocs\clothing-brand-website"
extensions = ('.php', '.html', '.css', '.scss', '.js')

def replace_in_file(filepath):
    try:
        with open(filepath, 'r', encoding='utf-8') as f:
            content = f.read()
    except Exception as e:
        return

    original_content = content

    # Fix malformed quotes around Cormorant Garamond
    content = content.replace("\\''Cormorant Garamond'\\'", "'Cormorant Garamond'")
    content = content.replace("\\'Cormorant Garamond\\'", "'Cormorant Garamond'")
    content = content.replace("\"'Cormorant Garamond'\"", "'Cormorant Garamond'")
    content = content.replace("''Cormorant Garamond''", "'Cormorant Garamond'")
    content = content.replace("'Cormorant Garamond', 'MinionPro', serif", "'Cormorant Garamond', serif")
    
    if content != original_content:
        try:
            with open(filepath, 'w', encoding='utf-8') as f:
                f.write(content)
            print(f"Updated {filepath}")
        except:
            pass

for root, dirs, files in os.walk(directory):
    if any(skip in root for skip in ['.git', '.gemini', 'node_modules', 'vendor', 'PHPMailer']):
        continue
    for file in files:
        if file.endswith(extensions):
            replace_in_file(os.path.join(root, file))
print("Done quote cleanup!")
