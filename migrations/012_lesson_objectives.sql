-- Lernziele je Lektion (optional): Freitext, idealerweise ein Ziel pro Zeile.
-- Gehen ueber die API (api_structured_data.php -> lesson_objectives) an die DRP
-- und speisen dort den Lernziel-Abgleich (pro Ziel: erreicht | teilweise | offen).
-- NULL = keine Lernziele -> der Abgleich entfaellt (bisheriges Verhalten).
-- Additiv (NULL-Spalte) -> VOR dem Deploy ausfuehren: lessons.php und
-- api_structured_data.php selektieren die Spalte direkt, ohne Fallback.

ALTER TABLE lessons ADD COLUMN lernziele TEXT NULL AFTER feedback_question;
