import os
import re

files = [
    r"c:\xampp\htdocs\clothing-brand-website\styles.css",
    r"c:\xampp\htdocs\clothing-brand-website\redesign.css"
]

for filepath in files:
    with open(filepath, 'r', encoding='utf-8') as f:
        content = f.read()

    # Change 400, 500 to 300
    content = re.sub(r'font-weight:\s*400\b', 'font-weight: 300', content)
    content = re.sub(r'font-weight:\s*500\b', 'font-weight: 300', content)
    
    # Change 600 to 700
    content = re.sub(r'font-weight:\s*600\b', 'font-weight: 700', content)

    with open(filepath, 'w', encoding='utf-8') as f:
        f.write(content)
        
print("Updated weights in CSS files")
