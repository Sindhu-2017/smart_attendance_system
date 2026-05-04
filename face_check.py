# face_check.py
import cv2
import sys

img_path = sys.argv[1]

img = cv2.imread(img_path)
if img is None:
    print(0)
    sys.exit()

# Resize to stable resolution
img = cv2.resize(img, (640, 480))

gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
gray = cv2.equalizeHist(gray)

# Load Haar Cascade
face_cascade = cv2.CascadeClassifier(
    cv2.data.haarcascades + "haarcascade_frontalface_default.xml"
)

faces = face_cascade.detectMultiScale(
    gray,
    scaleFactor=1.1,        # strict detection
    minNeighbors=7,         # reduce false positives
    minSize=(140, 140),     # IMPORTANT: blocks distant/group faces
    flags=cv2.CASCADE_SCALE_IMAGE
)

# Print number of detected faces
print(len(faces))
