# האתר של אמיר פינטו – onepod.co

- `amir-pinto/` – ערכת העיצוב (WordPress block theme).
- `amir-site-import/` – תוסף חד-פעמי שמייבא את התוכן מהאתר הישן.
- `guide/` – מדריך ההתקנה.

## איך מפרסמים עדכון לאתר
1. משנים את הקוד בתיקייה `amir-pinto/`.
2. מעלים את המספר בשורה `Version:` בקובץ `amir-pinto/style.css` (למשל 1.0.0 ← 1.0.1).
3. אם השינוי חייב לגעת בתוכן של עמודים קיימים, מוסיפים פונקציה ממוספרת ב-`amir_theme_migrations()` שבקובץ `amir-pinto/inc/updater.php`.
4. שומרים (commit), דוחפים (push) ויוצרים תגית עם אותו מספר: `git tag v1.0.1 && git push --tags`.
5. GitHub בונה את `amir-pinto.zip` ומפרסם גרסה. באתר מופיע "עדכון זמין" בלוח הבקרה ← עדכונים.
