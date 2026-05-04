import cv2
import numpy as np
import os
import mysql.connector

# -------- DB CONFIG --------
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "smart_attendance"
}

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

dataset_path = os.path.join(BASE_DIR, "face_data", "dataset")
model_path = os.path.join(BASE_DIR, "face_model", "trainer.yml")


recognizer = cv2.face.LBPHFaceRecognizer_create()

faces = []
ids = []
label_map = {}
current_id = 0

for regno in os.listdir(dataset_path):
    person_path = os.path.join(dataset_path, regno)

    if not os.path.isdir(person_path):
        continue

    label_map[current_id] = regno

    for image in os.listdir(person_path):
        img_path = os.path.join(person_path, image)
        gray_img = cv2.imread(img_path, cv2.IMREAD_GRAYSCALE)

        faces.append(gray_img)
        ids.append(current_id)

    current_id += 1

if len(faces) == 0:
    print("No training data found.")
    exit()

recognizer.train(faces, np.array(ids))
recognizer.save(model_path)

# -------- UPDATE DATABASE --------
conn = mysql.connector.connect(**DB_CONFIG)
cursor = conn.cursor()

cursor.execute("""
UPDATE face_datasets
SET trained = 1,
    model_path = %s
""", (model_path,))

conn.commit()
cursor.close()
conn.close()

print("Training completed and database updated.")
