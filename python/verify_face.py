import cv2
import sys
import os

# =============================
# CHECK ARGUMENTS
# =============================
if len(sys.argv) != 3:
    print("ERROR")
    sys.exit()

regno_input = sys.argv[1]
selfie_path = sys.argv[2]

# =============================
# PROJECT BASE PATH
# =============================
BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
model_path = os.path.join(BASE_DIR, "face_model", "trainer.yml")
dataset_path = os.path.join(BASE_DIR, "face_data", "dataset")

# =============================
# CHECK MODEL
# =============================
if not os.path.exists(model_path):
    print("MODEL_NOT_FOUND")
    sys.exit()

# =============================
# LOAD MODEL
# =============================
try:
    recognizer = cv2.face.LBPHFaceRecognizer_create()
    recognizer.read(model_path)
except:
    print("MODEL_LOAD_FAILED")
    sys.exit()

# =============================
# LOAD HAAR CASCADE
# =============================
face_detector = cv2.CascadeClassifier(
    cv2.data.haarcascades + "haarcascade_frontalface_default.xml"
)

# =============================
# READ IMAGE
# =============================
img = cv2.imread(selfie_path)

if img is None:
    print("IMAGE_NOT_FOUND")
    sys.exit()

gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)

faces = face_detector.detectMultiScale(
    gray,
    scaleFactor=1.2,
    minNeighbors=5,
    minSize=(80, 80)
)

# Only one face allowed
if len(faces) != 1:
    print("MULTIPLE_OR_NO_FACE")
    sys.exit()

(x, y, w, h) = faces[0]
face_img = gray[y:y+h, x:x+w]

# Resize MUST match training size
face_img = cv2.resize(face_img, (200, 200))

# =============================
# PREDICT
# =============================
label, confidence = recognizer.predict(face_img)

# Lower confidence = better match
THRESHOLD = 80

# =============================
# MAP LABEL TO REGNO
# =============================
try:
    regno_list = sorted(os.listdir(dataset_path))
except:
    print("DATASET_NOT_FOUND")
    sys.exit()

if label >= len(regno_list):
    print("NO_MATCH")
    sys.exit()

predicted_regno = regno_list[label]

# =============================
# FINAL CHECK
# =============================
if confidence < THRESHOLD and predicted_regno == regno_input:
    print("MATCH")
else:
    print("NO_MATCH")
