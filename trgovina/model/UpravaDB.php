<?php

require_once __DIR__ . '/DBInit.php';

class UpravaDB {

    // Posodobitev osebnih podatkov
    public static function posodobiProfil($id, $ime, $priimek, $eposta) {
        $db = DBInit::getInstance();

        $sql = "UPDATE uporabniki
                SET ime = ?, priimek = ?, eposta = ?
                WHERE id = ? AND aktiven = 1
                AND vloga IN ('administrator', 'prodajalec')";

        try {
            $stmt = $db->prepare($sql);
            $stmt->execute([$ime, $priimek, $eposta, $id]);
            return true;
        } catch (PDOException $e) {
            // E-pošta je že zasedena
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }
}