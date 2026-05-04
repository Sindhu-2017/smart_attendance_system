import cv2
import os
import sys
import mysql.connector

# ---------- CONFIG ----------
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "smart_attendance"
}

if len(sys.argv) != 3:
    print("Usage: python capture_faces.py <student_id> <regno>")
    sys.exit()

student_id = sys.argv[1]
regno = sys.argv[2]

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
dataset_path = os.path.join(BASE_DIR, "face_data", "dataset", regno)


if not os.path.exists(dataset_path):
    os.makedirs(dataset_path)

# ---------- CAMERA ----------
cam = cv2.VideoCapture(0)
face_detector = cv2.CascadeClassifier(
    cv2.data.haarcascades + "haarcascade_frontalface_default.xml"
)

count = 0
print("Starting capture... Look at camera")

while True:
    ret, img = cam.read()
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

    faces = face_detector.detectMultiScale(gray, 1.3, 5)

    for (x, y, w, h) in faces:
        count += 1
        face_img = gray[y:y+h, x:x+w]

        cv2.imwrite(f"{dataset_path}/{count}.jpg", face_img)

        cv2.rectangle(img, (x,y), (x+w,y+h), (0,255,0), 2)
        cv2.imshow("Capturing Faces", img)

    if count >= 120:
        break

    if cv2.waitKey(100) & 0xff == 27:
        break

print("Face capture completed")
cam.release()
cv2.destroyAllWindows()

# ---------- SAVE TO DATABASE ----------
conn = mysql.connector.connect(**DB_CONFIG)
cursor = conn.cursor()

cursor.execute("""
INSERT INTO face_datasets (student_id, regno, image_count, trained)
VALUES (%s, %s, %s, 0)
ON DUPLICATE KEY UPDATE image_count=%s
""", (student_id, regno, count, count))

conn.commit()
cursor.close()
conn.close()

print("Database updated")
