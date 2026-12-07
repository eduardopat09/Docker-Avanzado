import os
import time
import mysql.connector
from mysql.connector import Error

DB_HOST = os.getenv("DB_HOST", "db")
DB_PORT = int(os.getenv("DB_PORT", "3306"))
DB_NAME = os.getenv("MYSQL_DATABASE", "app_db")
DB_USER = os.getenv("MYSQL_USER", "app_user")
DB_PASS = os.getenv("MYSQL_PASSWORD", "user_dev_123")


def conectar_mysql(reintentos=5, espera=3):
    for intento in range(1, reintentos + 1):
        try:
            conn = mysql.connector.connect(
                host=DB_HOST,
                port=DB_PORT,
                database=DB_NAME,
                user=DB_USER,
                password=DB_PASS,
            )
            if conn.is_connected():
                return conn
        except Error as e:
            print(f"[Intento {intento}/{reintentos}] Esperando a MySQL ({DB_HOST}:{DB_PORT}): {e}")
            time.sleep(espera)
    raise RuntimeError("No se pudo conectar a MySQL después de varios intentos.")


def main():
    print(f"Iniciando servicio Python. Conectando a {DB_HOST}:{DB_PORT}/{DB_NAME}...")
    conn = conectar_mysql()
    cursor = conn.cursor(dictionary=True)

    cursor.execute(
        "INSERT INTO mensajes (autor, contenido) VALUES (%s, %s)",
        ("Python Worker", "Conexión exitosa desde el contenedor Python"),
    )
    conn.commit()
    print("Registro insertado por Python correctamente.")

    while True:
        cursor.execute("SELECT id, autor, contenido, creado_en FROM mensajes ORDER BY id DESC LIMIT 5")
        filas = cursor.fetchall()
        print(f"--- Últimos mensajes en MySQL ({len(filas)}) ---")
        for fila in filas:
            print(f"[{fila['id']}] {fila['autor']}: {fila['contenido']}")
        time.sleep(30)


if __name__ == "__main__":
    main()
