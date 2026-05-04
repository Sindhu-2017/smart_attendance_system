<?php
function resolveActualFaculty($conn, $timetable_id, $date, $hour) {

    // 1️⃣ INTERCHANGE HOURS (TOP PRIORITY)
    $q = $conn->prepare("
        SELECT timetable_id_1, faculty_id_1,
               timetable_id_2, faculty_id_2
        FROM faculty_hour_swaps
        WHERE date = ?
          AND (
                timetable_id_1 = ?
             OR timetable_id_2 = ?
          )
        LIMIT 1
    ");
    $q->bind_param("sii", $date, $timetable_id, $timetable_id);
    $q->execute();
    $swap = $q->get_result()->fetch_assoc();
    $q->close();

    if ($swap) {
        if ($swap['timetable_id_1'] == $timetable_id) {
            return $swap['faculty_id_2'];
        }
        if ($swap['timetable_id_2'] == $timetable_id) {
            return $swap['faculty_id_1'];
        }
    }

    // 2️⃣ SUBSTITUTE
    $q = $conn->prepare("
        SELECT substitute_faculty_id
        FROM substitute_assignments
        WHERE timetable_id = ?
          AND date = ?
          AND hour = ?
        LIMIT 1
    ");
    $q->bind_param("isi", $timetable_id, $date, $hour);
    $q->execute();
    $sub = $q->get_result()->fetch_assoc();
    $q->close();

    if ($sub) {
        return $sub['substitute_faculty_id'];
    }

    // 3️⃣ ORIGINAL TIMETABLE FACULTY
    $q = $conn->prepare("
        SELECT teacher_id
        FROM timetable
        WHERE id = ?
        LIMIT 1
    ");
    $q->bind_param("i", $timetable_id);
    $q->execute();
    $t = $q->get_result()->fetch_assoc();
    $q->close();

    return $t['teacher_id'] ?? null;
}
