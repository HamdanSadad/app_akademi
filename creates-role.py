import os
import mysql.connector
from mysql.connector import Error
from dotenv import load_dotenv

def main():
    print("Role-based Config Generator")
    print("Enter role names (e.g., admin, dosen, mahasiswa). Press Enter on an empty line to finish.\n")

    roles = []
    while True:
        role_key = input("Enter role key (e.g., admin): ").strip()
        if not role_key:
            break
        if not role_key.isidentifier():
            print("⚠️  Invalid identifier. Gunakan huruf, angka, atau underscore (tidak boleh diawali angka).")
            continue
        roles.append(role_key.lower())

    if not roles:
        print("No roles provided. Exiting.")
        return

    # Load .env
    load_dotenv()

    db_config = {
        'host': os.getenv('DB_HOST'),
        'user': os.getenv('DB_USER'),
        'password': os.getenv('DB_PASSWORD', ''),
        'database': os.getenv('DB_NAME'),
        'port': int(os.getenv('DB_PORT', 3306)),
        'autocommit': False
    }

    connection = None
    try:
        connection = mysql.connector.connect(**db_config)
        if connection.is_connected():
            cursor = connection.cursor()

            # Update ENUM di tabel users
            enum_values = "', '".join(roles)
            alter_sql = f"ALTER TABLE `users` MODIFY COLUMN `role` ENUM('{enum_values}') NOT NULL;"
            cursor.execute(alter_sql)
            connection.commit()
            print(f"✅ MySQL `users.role` ENUM berhasil diupdate: {', '.join(roles)}")

    except Error as e:
        print(f"❌ MySQL Error: {e}")
        print("⚠️  Tetap lanjut generate file konfigurasi...")
    except Exception as e:
        print(f"❌ Error tak terduga: {e}")
    finally:
        if connection and connection.is_connected():
            cursor.close()
            connection.close()

    print(f"\n✅ Selesai! {len(roles)} role telah ditambahkan: {', '.join(roles)}")
    print("   Sekarang update manual file config/menu.json dengan role-role baru di atas.")

# Pastikan .env ada
if not os.path.exists('.env'):
    print("⚠️  Warning: file .env tidak ditemukan. Menggunakan variabel environment default.")

if __name__ == "__main__":
    main()