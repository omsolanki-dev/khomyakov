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

    # Replace 'MinionPro' (without space)
    content = re.sub(r"['\"]?MinionPro['\"]?", "'Cormorant Garamond'", content, flags=re.IGNORECASE)
    
    # Fix instances like 'Cormorant Garamond', 'Cormorant Garamond', serif
    content = content.replace("'Cormorant Garamond', 'Cormorant Garamond'", "'Cormorant Garamond'")
    
    # Remove @font-face blocks defining MinionPro if any are left
    content = re.sub(r'@font-face\s*\{[^}]*Cormorant Garamond[^}]*MinionPro-Regular\.otf[^}]*\}', '', content, flags=re.IGNORECASE)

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
print("Done cleanup for MinionPro!")
