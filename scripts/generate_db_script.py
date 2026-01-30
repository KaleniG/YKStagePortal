import pandas as pd

# --------- CONFIG ---------
nations_csv = "C:/Users/Babylon_utente/Desktop/stati.csv"
municipalities_csv = "C:/Users/Babylon_utente/Desktop/comuni.csv"
output_sql = "C:/Users/Babylon_utente/Desktop/insert_nations_municipalities.sql"

# --------- Load CSVs (CP1252 → UTF-8) ---------
nations_df = pd.read_csv(nations_csv, encoding="utf-8", sep=None, engine="python")
municipalities_df = pd.read_csv(municipalities_csv, encoding="utf-8", sep=None, engine="python")

# --------- Normalize column names ---------
nations_df.columns = ["name", "code"]
municipalities_df.columns = ["code", "name", "region", "province"]

# --------- Escape single quotes ---------
def esc(value):
    if pd.isna(value):
        return "NULL"
    return "'" + str(value).replace("'", "''") + "'"

# --------- Generate SQL ---------
sql_lines = []

sql_lines.append("-- NATIONS")
sql_lines.append("INSERT INTO nations (name, code) VALUES")
for i, row in nations_df.iterrows():
    values = f"({esc(row['name'])}, {esc(row['code'])})"
    sql_lines.append(values + ("," if i < len(nations_df)-1 else ""))

sql_lines.append(";\n")

sql_lines.append("-- MUNICIPALITIES")
sql_lines.append("INSERT INTO municipalities (code, name, region, province) VALUES")
for i, row in municipalities_df.iterrows():
    values = f"({esc(row['code'])}, {esc(row['name'])}, {esc(row['region'])}, {esc(row['province'])})"
    sql_lines.append(values + ("," if i < len(municipalities_df)-1 else ""))

sql_lines.append(";")

# --------- Save in UTF-8 ---------
with open(output_sql, "w", encoding="utf-8") as f:
    f.write("\n".join(sql_lines))

print(f"✅ SQL script generated in UTF-8: {output_sql}")