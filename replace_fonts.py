import os
import re
import sys

directory = r"c:\xampp\htdocs\clothing-brand-website"
extensions = ('.php', '.html', '.css', '.scss', '.js')

def clean_font_faces(content):
    content = re.sub(r'@font-face\s*\{[^}]+\}', '', content)
    return content

def replace_in_file(filepath):
    try:
        with open(filepath, 'r', encoding='utf-8') as f:
            content = f.read()
    except UnicodeDecodeError:
        try:
            with open(filepath, 'r', encoding='latin-1') as f:
                content = f.read()
        except:
            return
    except Exception as e:
        print(f"Error reading {filepath}: {e}")
        return

    original_content = content

    content = re.sub(r'<link[^>]*fonts\.googleapis\.com[^>]*>', '', content)
    content = re.sub(r'@import\s+url\([^)]*fonts\.googleapis\.com[^)]*\);?', '', content)

    if filepath.endswith('.css'):
        content = clean_font_faces(content)

    content = re.sub(r"['\"]?Minion Pro['\"]?", "'Cormorant Garamond'", content, flags=re.IGNORECASE)
    content = re.sub(r"['\"]?Montserrat['\"]?", "'Cormorant Garamond'", content, flags=re.IGNORECASE)
    content = re.sub(r"['\"]?Crimson Text['\"]?", "'Cormorant Garamond'", content, flags=re.IGNORECASE)
    content = re.sub(r"['\"]?Georgia['\"]?", "serif", content, flags=re.IGNORECASE)
    
    content = content.replace(", serif, serif", ", serif")
    content = content.replace(", serif, sans-serif", ", serif")

    if content != original_content:
        try:
            with open(filepath, 'w', encoding='utf-8') as f:
                f.write(content)
            print(f"Updated {filepath}")
        except Exception as e:
            print(f"Error writing {filepath}: {e}")

for root, dirs, files in os.walk(directory):
    if any(skip in root for skip in ['.git', '.gemini', 'node_modules', 'vendor', 'PHPMailer']):
        continue
    for file in files:
        if file.endswith(extensions):
            replace_in_file(os.path.join(root, file))
print("Done!")
