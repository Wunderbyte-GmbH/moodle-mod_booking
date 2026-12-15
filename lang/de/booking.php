<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * German translation of the booking module
 *
 * @package mod_booking
 * @copyright 2023 Wunderbyte GmbH <info@wunderbyte.at>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aboutmodaloptiondateform'] = 'Hier können Sie benutzerdefinierte Termine anlegen
(z.B. bei Block-Veranstaltungen oder wenn einzelne Termine von der Terminserie abweichen).';
$string['accept'] = 'Akzeptieren';
$string['accessdenied'] = 'Zugriff verweigert';
$string['action_createcertificate'] = 'Zertifikat erstellen';
$string['action_createcertificate_certid'] = 'Zertifikat-ID';
$string['action_createcertificate_issuemultiplecertificates'] = 'Mehrere Zertifikate ausstellen';
$string['action_createcertificate_issuemultiplecertificates_allow'] = 'Stellt ein Zertifikat aus, immer wenn die Bedingung erfüllt ist. (überschreibt die globale Einstellung)';
$string['action_createcertificate_issuemultiplecertificates_prevent'] = 'Stellt nur ein Zertifikat aus, auch wenn die Bedingung mehrmals erfüllt ist. (überschreibt die globale Einstellung)';
$string['action_createcertificate_issuemultiplecertificates_useglobal'] = 'Globale Einstellung verwenden';
$string['actionbuttonconfirm'] = 'Bestätigen';
$string['actionbuttondelete'] = 'Löschen';
$string['actionbuttondeny'] = 'Verweigern';
$string['actionoperator'] = 'Aktion';
$string['actionoperator:adddate'] = 'Füge Zeitraum hinzu';
$string['actionoperator:set'] = 'Ersetzen';
$string['actionoperator:subtract'] = 'Minus';
$string['actions'] = 'Aktionen';
$string['actionsonbookinganswer'] = 'Aktionen';
$string['activatemails'] = 'E-Mails aktivieren (Bestätigungen, Erinnerungen etc.)';
$string['active'] = 'Aktiv';
$string['activebookingoptions'] = 'Aktuelle Buchungsoptionen';
$string['activitycompletionsuccess'] = 'Alle Nutzer:innen wurden für den Aktivitätsabschluss ausgewählt';
$string['activitycompletiontext'] = 'Nachricht an Nutzer/in, wenn Buchungsoption abgeschlossen ist';
$string['activitycompletiontextmessage'] = 'Sie haben die folgende Buchungsoption abgeschlossen:
{$a->bookingdetails}
Zum Kurs: {$a->courselink}
Alle Buchungsoptionen ansehen: {$a->bookinglink}';
$string['activitycompletiontextsubject'] = 'Buchungsoption abgeschlossen';
$string['addastemplate'] = 'Als Vorlage hinzufügen';
$string['addastemplatename'] = 'Name der Vorlage (nur notwendig, wenn anders als Titel der Buchungsoption)';
$string['addastemplatename_help'] = 'Geben Sie einen Namen für diese Vorlage ein. Wenn angegeben, wird dieser Name als Anzeigename für die Vorlage verwendet anstelle des Buchungsoptionsnamens.';
$string['addbookingcampaign'] = 'Kampagne hinzufügen';
$string['addbookingrule'] = 'Regel hinzufügen';
$string['addcategory'] = 'Kategorien bearbeiten';
$string['addcertificatecondition'] = 'Zertifikatsbedingung hinzufügen';
$string['addcomment'] = 'Kommentar hinzufügen...';
$string['addcustomfieldorcomment'] = 'Kommentar oder benutzerdefiniertes Feld hinzufügen';
$string['adddatebutton'] = "Füge Datum hinzu";
$string['adddeputies'] = "Stellvertreter/innen anpassen";
$string['addedrecords'] = '{$a} Eintrag/Einträge hinzugefügt.';
$string['addholiday'] = 'Ferien(tag) hinzufügen';
$string['addingnotehere'] = ' Füge eine Notiz hinzu...';
$string['additionalpersons'] = 'Weitere Personen';
$string['additionalpricecategories'] = 'Preiskategorien hinzufügen oder bearbeiten';
$string['addmorebookings'] = 'Buchungen hinzufügen';
$string['addnewcategory'] = 'Neue Kategorie hinzufügen';
$string['addnewreporttemplate'] = 'Vorlage für Bericht hinzufügen';
$string['addnewtagtemplate'] = 'Hinzufügen';
$string['addnote'] = 'Anmerkung hinzufügen';
$string['addoption'] = 'Option hinzufügen';
$string['addoptiondate'] = 'Termin hinzufügen';
$string['addoptiondateseries'] = 'Terminserie erstellen';
$string['addoptiontofavorites'] = 'Zu Favoriten hinzufügen';
$string['addpricecategory'] = 'Neue Preiskategorie hinzufügen';
$string['addpricecategoryinfo'] = 'Sie können eine weitere Preiskategorie definieren.';
$string['address'] = 'Adresse';
$string['addsemester'] = 'Semester hinzufügen';
$string['addtocalendar'] = 'Zum Moodle-Kalender hinzufügen';
$string['addtocalendar_locked'] = '"Zum Moodle-Kalender hinzufügen" sperren';
$string['addtocalendar_locked_desc'] = 'Wenn aktiviert, ist das Auswahlfeld "Zum Moodle-Kalender hinzufügen" im Formular der Buchungsoption auf die oben eingestellte Vorbelegung fixiert und kann von Bearbeiter:innen der Option nicht geändert werden. Nutzer-Kalendereinträge für gebuchte Optionen werden unabhängig davon weiterhin erstellt.';
$string['addtocalendardefault'] = 'Vorbelegung von "Zum Moodle-Kalender hinzufügen" bei neuen Buchungsoptionen';
$string['addtocalendardefault_desc'] = 'Vorausgewählter Wert des Auswahlfelds "Zum Moodle-Kalender hinzufügen" beim Anlegen einer neuen Buchungsoption. "Website-Termin" greift nur für Nutzer:innen mit der Berechtigung mod/booking:createcalendarsiteevents (Administrator:innen haben sie immer) - für alle anderen wird stattdessen "Kurs-Termin" vorbelegt. Bestehende Buchungsoptionen, der CSV-Import und der Webservice sind von dieser Vorbelegung nicht betroffen.';
$string['addtocalendarlockedhint'] = 'Das Feld "Zum Moodle-Kalender hinzufügen" ist für alle Buchungsoptionen gesperrt (Plugin-Einstellung: "Zum Moodle-Kalender hinzufügen" sperren). Als Administrator:in können Sie es {$a}.';
$string['addtocalendarlockedhint_link'] = 'in den Plugin-Einstellungen entsperren';
$string['addtogroup'] = 'Nutzer:innen automatisch in Gruppe des verknüpften Kurses einschreiben';
$string['addtogroup_help'] = 'Nutzer:innen automatisch in eine Gruppe des Kurses eintragen, der in den Einstellungen der Buchungsoption verknüpft ist. Die Gruppe wird nach folgendem Schema automatisch erstellt: Aktivitätsname - Name der Buchungsoption';
$string['addtogroupofcurrentcourse'] = 'Nutzer:innen automatisch in Gruppe(n) des Kurses einschreiben, in dem sich diese Buchungsinstanz befindet';
$string['addtogroupofcurrentcourse_help'] = 'Wählen Sie die Gruppe(n) des Kurses aus, in dem sich diese Buchungsinstanz befindet. Nutzer:innen werden in diese Gruppen eingeschrieben, sobald sie mindestens eine Buchungsoption dieser Instanz gebucht haben. Die Gruppen müssen zuvor in diesem Kurs erstellt werden.<br>
Es ist auch möglich, Nutzer:innen für jede gebuchte Option in eine spezifische Gruppe einzuschreiben: Diese Gruppen werden automatisch erstellt und nach der jeweiligen Buchungsoption benannt.';
$string['addtogroupofcurrentcoursebookingoption'] = "In spezifische Gruppe für jede gebuchte Option einschreiben";
$string['addtogroupsofconnectedcourse'] = 'Nutzer:innen in Gruppe(n) des verknüpften Kurses einschreiben';
$string['addtogroupsofconnectedcourse_help'] = 'Wählen Sie die Gruppe(n) des verknüpften Kurses aus, in die Nutzer:innen bei der Buchung dieser Option eingeschrieben werden. Es können nur Gruppen des aktuell gespeicherten verknüpften Kurses gewählt werden - nach einem Kurswechsel bitte die Option zuerst speichern. Diese manuelle Auswahl ist nur verfügbar, solange "Nutzer:innen automatisch in Gruppe des verknüpften Kurses einschreiben" in den Einstellungen der Buchungsinstanz nicht aktiv ist.';
$string['addtogroupsofconnectedcourseinfo'] = 'Die Gruppe im verknüpften Kurs wird für diese Buchungsoption automatisch erstellt, weil "Nutzer:innen automatisch in Gruppe des verknüpften Kurses einschreiben" in den Einstellungen der Buchungsinstanz aktiv ist. Gruppen können daher hier nicht manuell ausgewählt werden.';
$string['addtogroupsofconnectedcoursenotfound'] = 'Folgende Gruppe(n) existieren im verknüpften Kurs nicht: {$a}. Bitte entfernen Sie sie aus der Auswahl.';
$string['addusertogroup'] = 'Benutzer:in zu Gruppe hinzufügen: ';
$string['adminpagename'] = 'Booking: {$a}';
$string['adminparameter_desc'] = "Benutze die Parameter aus den Admin Einstellungen.";
$string['adminparametervalue'] = "Admin Parameter";
$string['advancedoptions'] = 'Erweiterte Einstellungen';
$string['after'] = 'Nach';
$string['aftercompletedtext'] = 'Nach Aktivitätsabschluss';
$string['aftercompletedtext_help'] = 'Text, der nach dem Abschluss angezeigt wird';
$string['aftersubmitaction'] = 'Nach dem Speichern...';
$string['age'] = 'Alter';
$string['agent_booking_add_pricecat_capability_required'] = 'Zum Anlegen von Preiskategorien ist die Berechtigung moodle/site:config erforderlich.';
$string['agent_booking_blocker_followup_bookingpolicy'] = 'Bitte bestätigen Sie, wie die Zustimmung zur Buchungsrichtlinie übermittelt werden soll.';
$string['agent_booking_blocker_followup_customform'] = 'Bitte geben Sie die erforderlichen Werte für das benutzerdefinierte Formular an, die übermittelt werden sollen.';
$string['agent_booking_blocker_followup_customform_bookingpolicy'] = 'Bitte geben Sie die Werte für das benutzerdefinierte Formular an und bestätigen Sie, wie die Zustimmung zur Buchungsrichtlinie übermittelt werden soll.';
$string['agent_booking_blocker_followup_generic'] = 'Bitte geben Sie die erforderlichen Informationen an, um die blockierende(n) Bedingung(en) zu erfüllen.';
$string['agent_booking_book_users_booked'] = '{$a->count} Benutzer in Option id={$a->optionid} gebucht: {$a->userids}.';
$string['agent_booking_book_users_option_resolve_failed'] = 'Buchungsoption konnte nicht aufgelöst werden.';
$string['agent_booking_book_users_required_bookusersquery'] = 'Aus der angegebenen Abfrage konnten keine Benutzer ermittelt werden. Bitte geben Sie mindestens einen Benutzer per Name, E-Mail oder ID an.';
$string['agent_booking_book_users_soft_block'] = 'Benutzer {$a->userid} kann sich nicht selbst buchen ({$a->descriptions}), Sie haben jedoch das Recht, für ihn zu buchen.';
$string['agent_booking_book_users_soft_block_confirm'] = 'Möchten Sie wirklich fortfahren?';
$string['agent_booking_booked_users_label'] = 'Gebuchte Nutzer:innen';
$string['agent_booking_bulk_update_bookusersquery_unsupported'] = 'Feld "bookusersquery" wird für booking.bulk_update_options nicht unterstützt. Verwenden Sie booking.update_option für pro-Option Nutzerbuchungen.';
$string['agent_booking_bulk_update_choose_from_candidates'] = 'Die Buchungsoptionen dieser Aktivität sind aufgeführt (sichtbare zuerst): wählen Sie die gemeinten Optionen über ihre ids oder fragen Sie den Nutzer, welche gemeint sind.';
$string['agent_booking_bulk_update_completed'] = 'Massenaktualisierung abgeschlossen. Status: {$a}';
$string['agent_booking_bulk_update_failed'] = 'Massenaktualisierung fehlgeschlagen.';
$string['agent_booking_bulk_update_issue_user_question'] = 'Welche Optionen soll ich aktualisieren: alle Optionen, eine Auswahl per Abfrage, oder explizite Option-IDs?';
$string['agent_booking_bulk_update_missing_target'] = 'Bitte geben Sie optionids (Array), optionquery (String) an oder setzen Sie apply_to_all=true, um anzugeben, welche Optionen aktualisiert werden sollen.';
$string['agent_booking_bulk_update_no_matches'] = 'Keine Buchungsoptionen in dieser Instanz passen auf „{$a}".';
$string['agent_booking_bulk_update_no_options'] = 'Diese Buchungsinstanz hat keine Optionen, die geändert werden könnten.';
$string['agent_booking_bulk_update_no_preview'] = 'Es stehen keine kürzlich vorgeschauten Buchungsoptionen für diese Folgeanfrage zur Verfügung.';
$string['agent_booking_bulk_update_option_not_in_instance'] = 'Option id {$a} existiert nicht in dieser Buchungsinstanz.';
$string['agent_booking_bulk_update_optionfield_none_empty'] = 'Jede passende Buchungsoption hat für das Feld "{$a}" schon einen Wert.';
$string['agent_booking_cohort_multiple_match'] = 'Mehrere Kohorten stimmen mit "{$a->query}" überein: {$a->candidates}.';
$string['agent_booking_cohort_no_match'] = 'Keine Kohorte für die Suchanfrage "{$a}" gefunden.';
$string['agent_booking_competency_multiple_match'] = 'Mehrere Kompetenzen stimmen mit "{$a->query}" überein: {$a->candidates}.';
$string['agent_booking_competency_no_match'] = 'Keine Kompetenz für die Suchanfrage "{$a}" gefunden.';
$string['agent_booking_configure_choice_question'] = 'Welche Option meinen Sie für „{$a->setting}“? Zur Auswahl: {$a->choices}.';
$string['agent_booking_configure_requires_pro'] = 'Die Einstellung „{$a}“ braucht eine Booking-PRO-Lizenz. [Booking PRO erhalten](https://showroom.wunderbyte.at/course/view.php?id=62)';
$string['agent_booking_configure_unknown_field'] = 'Das Feld „{$a}" ist keine konfigurierbare Einstellung der Buchungsaktivität.';
$string['agent_booking_configure_unknown_field_question'] = 'Die Einstellung „{$a}" gibt es für diese Buchungsaktivität nicht. Welche der angebotenen Einstellungen meinen Sie?';
$string['agent_booking_configure_use_list_instance_settings'] = 'Dieser Skill aktualisiert ausschließlich die Einstellungen der Buchungsinstanz. Um die konfigurierbaren Felder und ihre aktuellen Werte aufzulisten, verwenden Sie den schreibgeschützten Skill mod_booking.list_instance_settings.';
$string['agent_booking_configure_value_invalid'] = 'Ein Wert hat nicht die erwartete Form (eine Zahl oder Ja/Nein bei einer Ein/Aus-Einstellung). Bitte geben Sie ihn noch einmal an.';
$string['agent_booking_course_no_shortname'] = 'Aufgelöster Kurs "{$a}" hat keinen Kurznamen.';
$string['agent_booking_create_normal_missing_duration'] = 'Für den normalen Buchungstyp bitte eine Dauer oder ein Enddatum/-uhrzeit angeben.';
$string['agent_booking_create_normal_missing_location'] = 'Für den normalen Buchungstyp bitte einen Ort oder eine Adresse angeben.';
$string['agent_booking_create_normal_missing_maxanswers'] = 'Für den normalen Buchungstyp bitte die maximale Teilnehmerzahl angeben.';
$string['agent_booking_create_normal_missing_startdate'] = 'Für den normalen Buchungstyp bitte ein Startdatum/-uhrzeit oder Datumsbereiche angeben.';
$string['agent_booking_create_normal_missing_teacher'] = 'Für den normalen Buchungstyp bitte einen Lehrenden oder eine Lehrenden-E-Mail angeben.';
$string['agent_booking_create_option_confirm_missing_values'] = 'Bitte bestätigen Sie, dass fehlende Werte leer/Standard bleiben dürfen, oder geben Sie Overrides an, um fortzufahren.';
$string['agent_booking_create_option_duplicate_exists_multiple_question'] = 'Mehrere Optionen mit diesem Titelmuster existieren. Möchten Sie trotzdem eine neue mit demselben Titel erstellen?';
$string['agent_booking_create_option_duplicate_exists_single_question'] = 'Eine Buchungsoption mit diesem Titel existiert bereits (id={$a}). Möchten Sie eine weitere mit demselben Titel erstellen?';
$string['agent_booking_create_option_exists_multiple'] = 'Eine oder mehrere Buchungsoptionen mit exakt diesem Titel existieren bereits: {$a}. Möchten Sie stattdessen eine davon aktualisieren?';
$string['agent_booking_create_option_exists_single'] = 'Eine Buchungsoption mit exakt diesem Titel existiert bereits (id={$a}). Möchten Sie diese Option statt einer Neuanlage aktualisieren?';
$string['agent_booking_create_option_location_not_found_question'] = 'Wenn dieser Ort nicht aufgelöst werden kann, soll ich ihn anlegen und dann mit der Erstellung der Buchungsoption fortfahren?';
$string['agent_booking_create_option_missing_title'] = 'Bitte geben Sie einen Titel für die Buchungsoption an.';
$string['agent_booking_create_option_placeholder_override_required'] = 'Die Felder "{$a->labels}" sind leer. Um fortzufahren, fügen Sie bitte die Overrides ["{$a->fields}"] in den Befehl ein.';
$string['agent_booking_create_option_placeholder_override_required_single'] = 'Das Feld "{$a->label}" ist leer. Um fortzufahren, fügen Sie bitte das Override ["{$a->field}"] in den Befehl ein.';
$string['agent_booking_create_option_plan_step_all_sessions'] = 'Alle Termine gehören zu dieser einen Option';
$string['agent_booking_create_option_plan_step_sessions_question'] = 'Diese Option ist Schritt {$a->index} von {$a->total} eines Plans und trägt {$a->count} Termine. Welcher Termin gehört zu diesem Schritt, oder gehören alle zu dieser einen Option?';
$string['agent_booking_create_option_which_title_question'] = 'Welchen Titel soll die neue Buchungsoption haben?';
$string['agent_booking_create_selflearning_missing_duration'] = 'Für den Selbstlerntyp bitte eine Dauer (in Sekunden) angeben.';
$string['agent_booking_create_selflearning_missing_maxanswers'] = 'Für den Selbstlerntyp bitte die maximale Teilnehmerzahl angeben.';
$string['agent_booking_create_selflearning_missing_teacher'] = 'Für den Selbstlerntyp bitte einen Lehrenden oder eine Lehrenden-E-Mail angeben.';
$string['agent_booking_create_slotbooking_duration_equals_window'] = 'Die Slot-Dauer ({$a->slotminutes} Min.) deckt das gesamte tägliche Zeitfenster {$a->opening}-{$a->closing} ({$a->windowminutes} Min.) ab, es gäbe also nur einen Slot pro Tag. Ist eine kürzere Slot-Dauer gemeint (z. B. 30 Minuten), oder soll wirklich ein einziger Slot das ganze Fenster abdecken?';
$string['agent_booking_create_slotbooking_missing_custom_duration'] = 'Für den benutzerdefinierten Slot-Typ bitte die maximale Slot-Dauer in Sekunden angeben (slot_custom_max_duration).';
$string['agent_booking_create_slotbooking_missing_duration'] = 'Für den Slot-Buchungstyp bitte die Slot-Dauer in Minuten angeben (slot_duration_minutes).';
$string['agent_booking_create_slotbooking_missing_participants'] = 'Für den Slot-Buchungstyp bitte angeben, wie viele Personen jeden Slot buchen können (slot_max_participants_per_slot).';
$string['agent_booking_create_slotbooking_missing_timewindow'] = 'Für den Slot-Buchungstyp bitte die täglichen Oeffnungs- und Schliesszeiten angeben (slot_opening_time, slot_closing_time).';
$string['agent_booking_create_slotbooking_missing_weekday'] = 'Für den Slot-Buchungstyp bitte angeben, an welchen Wochentag(en) Slots angeboten werden sollen (slot_day_1=Montag ... slot_day_7=Sonntag). Nur die gewünschten Tage auf true setzen; alle anderen weglassen oder auf false setzen.';
$string['agent_booking_customformelement_invalid_formtype'] = 'customformelements[{$a->n}].formtype muss einer der folgenden Werte sein: {$a->types}.';
$string['agent_booking_customformelement_label_required'] = 'customformelements[{$a->n}].label ist für den Formtyp "{$a->formtype}" erforderlich.';
$string['agent_booking_customformelement_not_object'] = 'customformelements[{$a}] muss ein Objekt sein.';
$string['agent_booking_customformelements_max'] = 'Feld "customformelements" unterstützt höchstens 50 Elemente.';
$string['agent_booking_details_error_option_out_of_scope'] = 'Diese Buchungsoption gehört nicht zu der Buchungsaktivität, in der Sie gerade arbeiten. Ihre Details sind hier daher nicht verfügbar.';
$string['agent_booking_details_option_in_other_activity'] = 'Sie gehört zur Buchungsaktivität „{$a->name}“ ({$a->url}); dort können ihre Details abgerufen werden.';
$string['agent_booking_diagnose_ambiguity_last_preview_multiple'] = 'Ihre letzte Vorschau enthält mehrere Optionen. Bitte sagen Sie mir, welche Sie meinen.';
$string['agent_booking_diagnose_ambiguity_option_required'] = 'Welche Buchungsoption meinen Sie? Bitte geben Sie den Titel oder die ID der Option an.';
$string['agent_booking_diagnose_ambiguity_option_specify'] = 'Bitte präzisieren Sie die Buchungsoption.';
$string['agent_booking_diagnose_ambiguity_option_title_or_id'] = 'Bitte geben Sie den Titel oder die ID der Buchungsoption an.';
$string['agent_booking_diagnose_cancel_other_user_permission_denied'] = 'Sie dürfen keine Stornodiagnose für andere Nutzer:innen ausführen.';
$string['agent_booking_diagnose_cancel_reason_activity_completed'] = 'Stornieren ist nicht möglich, weil diese Buchungsaktivität für Sie bereits abgeschlossen ist.';
$string['agent_booking_diagnose_cancel_reason_activity_completed_other'] = 'Stornieren ist nicht möglich, weil diese Buchungsaktivität für die ausgewählte Person bereits abgeschlossen ist.';
$string['agent_booking_diagnose_cancel_reason_cancel_button_available'] = 'cancelmyself (id=105) ist aktuell die höchste blockierende Condition, daher sollte der Stornoablauf verfügbar sein.';
$string['agent_booking_diagnose_cancel_reason_concrete_coolingoff_active'] = 'Konkrete Einstellung: booking/coolingoffperiod = {$a} Sekunden. Admin-Aktion: Cooling-off-Phase verkürzen oder auf 0 setzen.';
$string['agent_booking_diagnose_cancel_reason_concrete_effective_canceluntil_passed'] = 'Konkrete Einstellung: Die wirksame Stornofrist (aus den Instanzeinstellungen berechnet) ist abgelaufen: {$a->timestamp} ({$a->date}). Admin-Aktion: allowupdatedays/allowupdatetimestamp oder die relative Stornoregel anpassen.';
$string['agent_booking_diagnose_cancel_reason_concrete_enrollink_used'] = 'Konkreter Zustand: Eine andere Person ist über den Einschreibelink dieser Buchungsantwort gebucht (booking_enrollink_items mit consumed = 1 zum Bundle der Antwort). Selbststorno ist absichtlich gesperrt; bei Bedarf muss eine Kassier:in oder eine Person mit Buchungsverwaltungsrechten die Buchung stornieren (über den Link gebuchte Personen bleiben gebucht, der Link wird ungültig).';
$string['agent_booking_diagnose_cancel_reason_concrete_instance_cancancelbook_disabled'] = 'Konkrete Einstellung: booking.cancancelbook != 1. Admin-Aktion: In der Buchungsinstanz "Nutzern erlauben, ihre Buchung selbst zu stornieren" aktivieren.';
$string['agent_booking_diagnose_cancel_reason_concrete_instance_disablecancel'] = 'Konkrete Einstellung: booking.json.disablecancel = 1 (instanzweite Stornosperre). Admin-Aktion: In der Buchungsinstanz "Stornierung für die gesamte Buchungsinstanz deaktivieren" ausschalten.';
$string['agent_booking_diagnose_cancel_reason_concrete_notbooked_state'] = 'Konkreter Zustand: bookinginformation.notbooked ist gesetzt. Ohne aktive Buchung ist Selbststorno nicht verfügbar.';
$string['agent_booking_diagnose_cancel_reason_concrete_option_canceluntil_passed'] = 'Konkrete Einstellung: booking_option.json.canceluntil = {$a->timestamp} ({$a->date}) liegt in der Vergangenheit. Admin-Aktion: canceluntil auf einen zukünftigen Zeitpunkt setzen oder diese Restriktion entfernen.';
$string['agent_booking_diagnose_cancel_reason_concrete_option_disablecancel'] = 'Konkrete Einstellung: booking_option.json.disablecancel = 1 (nur diese Option). Admin-Aktion: In den erweiterten Optionseinstellungen "Stornierung dieser Buchungsoption deaktivieren" ausschalten.';
$string['agent_booking_diagnose_cancel_reason_coolingoff_active'] = 'Eine Cooling-off-Phase ist aktiv ({$a} Sekunden), daher ist Stornieren vorübergehend blockiert.';
$string['agent_booking_diagnose_cancel_reason_effective_canceluntil_passed'] = 'Die wirksame Stornofrist ist abgelaufen (bis {$a}).';
$string['agent_booking_diagnose_cancel_reason_elective_reservation'] = 'Sie haben aktuell nur eine Reservierung im Wahlkontext; in diesem Zustand ist Selbststorno nicht möglich.';
$string['agent_booking_diagnose_cancel_reason_elective_reservation_other'] = 'Die ausgewählte Person hat aktuell nur eine Reservierung im Wahlkontext; in diesem Zustand ist Selbststorno nicht möglich.';
$string['agent_booking_diagnose_cancel_reason_enrollink_used'] = 'Sie haben Plätze für andere Personen gebucht und jemand hat sich bereits über Ihren Einschreibelink eingebucht, daher können Sie diese Buchung nicht mehr stornieren.';
$string['agent_booking_diagnose_cancel_reason_enrollink_used_other'] = 'Die ausgewählte Person hat Plätze für andere Personen gebucht und jemand hat sich bereits über ihren Einschreibelink eingebucht, daher kann sie diese Buchung nicht mehr stornieren.';
$string['agent_booking_diagnose_cancel_reason_instance_cancancelbook_disabled'] = 'Selbststorno ist in dieser Buchungsinstanz deaktiviert (cancancelbook ist nicht aktiv).';
$string['agent_booking_diagnose_cancel_reason_instance_disablecancel'] = 'Stornieren ist für die gesamte Buchungsinstanz deaktiviert.';
$string['agent_booking_diagnose_cancel_reason_none'] = 'Aus dem aktuellen Zustand konnte kein konkreter Storno-Blocker abgeleitet werden.';
$string['agent_booking_diagnose_cancel_reason_not_booked'] = 'Sie sind für diese Option aktuell nicht gebucht.';
$string['agent_booking_diagnose_cancel_reason_not_booked_other'] = 'Die ausgewählte Person ist für diese Option aktuell nicht gebucht.';
$string['agent_booking_diagnose_cancel_reason_option_canceluntil_passed'] = 'Diese Option hat eine eigene Stornofrist, und diese ist bereits abgelaufen (bis {$a}).';
$string['agent_booking_diagnose_cancel_reason_option_disablecancel'] = 'Stornieren ist direkt in dieser Buchungsoption deaktiviert.';
$string['agent_booking_diagnose_cancel_reason_price_without_shopping_cart'] = 'Diese Option verwendet Preise, aber local_shopping_cart ist nicht verfügbar; dadurch ist Stornieren deaktiviert.';
$string['agent_booking_diagnose_cancel_reason_reserved_state'] = 'Sie haben derzeit nur einen Reservierungsstatus; dieser Stornoablauf ist damit nicht verfügbar.';
$string['agent_booking_diagnose_cancel_reason_reserved_state_other'] = 'Die ausgewählte Person hat derzeit nur einen Reservierungsstatus; dieser Stornoablauf ist damit nicht verfügbar.';
$string['agent_booking_diagnose_cancel_reason_shopping_cart_denies_cancel'] = 'Shopping-Cart-Regeln blockieren die Stornierung für diese Option.';
$string['agent_booking_diagnose_cancel_reason_waitinglist_confirmation_pending'] = 'Sie stehen auf der Warteliste mit bestätigungsbezogenem Wartelistenstatus; dadurch ist Stornieren blockiert.';
$string['agent_booking_diagnose_cancel_reason_waitinglist_no_confirmation_flow'] = 'Sie stehen auf der Warteliste ohne Bestätigungsablauf und die Option ist nicht voll; dadurch ist diese Stornoaktion blockiert.';
$string['agent_booking_diagnose_cancel_required_question'] = 'Das Feld "question" ist für diagnose_cancellation_issue erforderlich.';
$string['agent_booking_diagnose_cancellation_user_resolve_failed'] = 'Zielbenutzer konnte nicht aufgelöst werden.';
$string['agent_booking_diagnose_check_activityvisible'] = 'Buchungsaktivität verfügbar';
$string['agent_booking_diagnose_check_banned'] = 'Benutzername nicht gesperrt';
$string['agent_booking_diagnose_check_bookingenabled'] = 'Buchung für diese Aktivität aktiviert';
$string['agent_booking_diagnose_check_capacity'] = 'Freie Plätze';
$string['agent_booking_diagnose_check_conditions'] = 'Buchungsbedingungen';
$string['agent_booking_diagnose_check_enrolment'] = 'Einschreibung im Kurs';
$string['agent_booking_diagnose_check_maxperuser'] = 'Buchungslimit pro Person';
$string['agent_booking_diagnose_check_optionvisible'] = 'Option sichtbar';
$string['agent_booking_diagnose_check_rules'] = 'Auf diese Option angewendete Buchungsregeln';
$string['agent_booking_diagnose_check_ruletimewindow'] = 'Zeitfenster der Mail-Regeln nach dem Ende der Option';
$string['agent_booking_diagnose_check_status'] = 'Buchungsstatus';
$string['agent_booking_diagnose_context_rules_restricted'] = 'Diese Option schränkt ein, welche Buchungsregeln auf sie angewendet werden: {$a->applied} von {$a->total} Regel(n) greifen.';
$string['agent_booking_diagnose_error_last_preview_none'] = 'Es gibt keine kürzlich vorgeschlagene Option, auf die verwiesen werden kann.';
$string['agent_booking_diagnose_error_option_not_in_instance'] = 'Die angegebene optionid gehört nicht zu dieser Buchungsinstanz.';
$string['agent_booking_diagnose_error_option_resolve'] = 'Die Buchungsoption konnte nicht aufgelöst werden.';
$string['agent_booking_diagnose_error_user_not_found'] = 'Kein Benutzer passt zu "{$a}". Bitte geben Sie den genauen Namen, die E-Mail oder die Nutzer-ID an.';
$string['agent_booking_diagnose_error_user_resolution_failed'] = 'Der Benutzer konnte aus "{$a}" nicht ermittelt werden. Bitte geben Sie den genauen Namen, die E-Mail oder die Nutzer-ID an.';
$string['agent_booking_diagnose_finding_activityvisible_fail'] = 'Die Buchungsaktivität ist derzeit nicht verfügbar.';
$string['agent_booking_diagnose_finding_activityvisible_fail_info'] = 'Die Buchungsaktivität ist derzeit nicht verfügbar: {$a}';
$string['agent_booking_diagnose_finding_activityvisible_ok'] = 'Die Buchungsaktivität ist verfügbar.';
$string['agent_booking_diagnose_finding_banned_fail'] = 'Der Benutzername steht auf der Sperrliste dieser Aktivität.';
$string['agent_booking_diagnose_finding_banned_ok'] = 'Der Benutzername steht nicht auf der Sperrliste.';
$string['agent_booking_diagnose_finding_bookingenabled_fail'] = 'Buchung ist für die gesamte Aktivität abgeschaltet.';
$string['agent_booking_diagnose_finding_bookingenabled_ok'] = 'Buchung ist aktiviert.';
$string['agent_booking_diagnose_finding_capacity_full'] = 'Ausgebucht, und es ist keine Warteliste eingerichtet.';
$string['agent_booking_diagnose_finding_capacity_ok'] = 'Es sind Plätze frei.';
$string['agent_booking_diagnose_finding_capacity_waitinglist_available'] = 'Ausgebucht, aber auf der Warteliste ist noch Platz.';
$string['agent_booking_diagnose_finding_capacity_waitinglist_full'] = 'Ausgebucht, und die Warteliste ist ebenfalls voll.';
$string['agent_booking_diagnose_finding_conditions_fail'] = '{$a} Bedingung(en) blockieren diese Buchung.';
$string['agent_booking_diagnose_finding_conditions_ok'] = 'Keine Bedingung blockiert diese Buchung.';
$string['agent_booking_diagnose_finding_enrolment_fail'] = 'Nicht im Kurs eingeschrieben.';
$string['agent_booking_diagnose_finding_enrolment_ok'] = 'Im Kurs eingeschrieben.';
$string['agent_booking_diagnose_finding_maxperuser_fail'] = 'Limit erreicht: {$a->current} von {$a->max} Buchungen verbraucht.';
$string['agent_booking_diagnose_finding_maxperuser_none'] = 'Kein Limit konfiguriert.';
$string['agent_booking_diagnose_finding_maxperuser_ok'] = '{$a->current} von {$a->max} Buchungen verbraucht.';
$string['agent_booking_diagnose_finding_optionvisible_hidden'] = 'Die Option ist verborgen und ohne zusätzliche Rechte nicht buchbar.';
$string['agent_booking_diagnose_finding_optionvisible_notinlist'] = 'Die Option wird nicht in der Liste angezeigt, ist aber über einen Direktlink erreichbar.';
$string['agent_booking_diagnose_finding_optionvisible_ok'] = 'Die Option ist sichtbar.';
$string['agent_booking_diagnose_finding_rules_confirmation_off'] = 'Nur {$a->applied} von {$a->total} Regel(n) greifen. Davon abgeschaltet: {$a->names}.';
$string['agent_booking_diagnose_finding_rules_ok'] = 'Alle {$a} Regel(n) dieses Kontexts greifen.';
$string['agent_booking_diagnose_finding_rules_restricted'] = 'Nur {$a->applied} von {$a->total} Regel(n) greifen, alle Buchungsbestätigungs-Regeln sind aber dabei.';
$string['agent_booking_diagnose_finding_ruletimewindow_confirmation_expired'] = 'Die Buchung erfolgte, nachdem diese Regel(n) für die Buchungsbestätigung am {$a->date} aufgehört hatte(n) zu gelten: {$a->names}.';
$string['agent_booking_diagnose_finding_ruletimewindow_confirmation_expired_now'] = 'Diese Regel(n) für die Buchungsbestätigung gelten seit {$a->date} nicht mehr, eine jetzt gemachte Buchung wird daher nicht bestätigt: {$a->names}.';
$string['agent_booking_diagnose_finding_ruletimewindow_ok'] = 'Keine angewendete Mail-Regel hat ihr Zeitfenster nach dem Ende der Option überschritten.';
$string['agent_booking_diagnose_finding_ruletimewindow_other_expired'] = '{$a} weitere Mail-Regel(n) gelten nicht mehr, weil ihr Zeitfenster nach dem Ende der Option abgelaufen ist. Keine davon verschickt eine Buchungsbestätigung.';
$string['agent_booking_diagnose_finding_status_booked'] = 'Gebucht.';
$string['agent_booking_diagnose_finding_status_notbooked'] = 'Nicht gebucht.';
$string['agent_booking_diagnose_finding_status_notifylist'] = 'Nur auf der Benachrichtigungsliste, nicht gebucht.';
$string['agent_booking_diagnose_finding_status_reserved'] = 'Reserviert, noch nicht bestätigt.';
$string['agent_booking_diagnose_finding_status_waitinglist'] = 'Auf der Warteliste.';
$string['agent_booking_diagnose_intro_checked_option'] = 'Ich habe Ihre Buchungssituation für "{$a}" geprüft.';
$string['agent_booking_diagnose_intro_checked_option_other'] = 'Ich habe die Buchungssituation der ausgewählten Person für "{$a}" geprüft.';
$string['agent_booking_diagnose_other_user_permission_denied'] = 'Sie dürfen keine Buchungsdiagnose für andere Nutzer:innen ausführen.';
$string['agent_booking_diagnose_reason_banned_username'] = 'Ihr Benutzername steht auf der Sperrliste dieser Buchungsinstanz.';
$string['agent_booking_diagnose_reason_banned_username_concrete'] = 'Konkrete Einstellung: booking.banusernames enthält diesen Benutzernamen. Admin-Aktion: Den Benutzernamen aus dem Feld "Gesperrte Benutzernamen" in den Instanzeinstellungen entfernen.';
$string['agent_booking_diagnose_reason_banned_username_other'] = 'Der Benutzername der ausgewählten Person steht auf der Sperrliste dieser Buchungsinstanz.';
$string['agent_booking_diagnose_reason_cannot_book_already_booked'] = 'Sie sind bereits gebucht, daher ist eine weitere normale Buchung nicht verfügbar.';
$string['agent_booking_diagnose_reason_cannot_book_already_booked_other'] = 'Die ausgewählte Person ist bereits gebucht, daher ist eine weitere normale Buchung nicht verfügbar.';
$string['agent_booking_diagnose_reason_cannot_book_fully_booked'] = 'Die Option ist derzeit voll belegt.';
$string['agent_booking_diagnose_reason_cannot_book_no_waitinglist'] = 'Diese Option bietet keine Warteliste an.';
$string['agent_booking_diagnose_reason_cannot_book_waitinglist_available'] = 'Die regulären Plätze sind voll, aber auf der Warteliste sind noch Plätze frei.';
$string['agent_booking_diagnose_reason_cannot_book_waitinglist_full'] = 'Die Warteliste ist ebenfalls voll.';
$string['agent_booking_diagnose_reason_instance_disablebooking'] = 'Das Buchen ist für diese gesamte Buchungsinstanz aktuell deaktiviert.';
$string['agent_booking_diagnose_reason_instance_disablebooking_concrete'] = 'Konkrete Einstellung: booking.json.disablebooking = 1. Admin-Aktion: In den Instanzeinstellungen "Buchen für diese Instanz deaktivieren" deaktivieren.';
$string['agent_booking_diagnose_reason_maxperuser_exceeded'] = 'Die maximale Anzahl an Buchungen pro Nutzer:in wurde erreicht ({$a} Buchungen erlaubt).';
$string['agent_booking_diagnose_reason_maxperuser_exceeded_concrete'] = 'Konkrete Einstellung: booking.maxperuser = {$a->max}. Aktive Buchungen dieser Person in dieser Instanz: {$a->current}. Admin-Aktion: Eine bestehende Buchung stornieren oder maxperuser in den Instanzeinstellungen erhöhen.';
$string['agent_booking_diagnose_reason_maxperuser_exceeded_other'] = 'Die ausgewählte Person hat die maximale Anzahl an Buchungen pro Nutzer:in erreicht ({$a} Buchungen erlaubt).';
$string['agent_booking_diagnose_reason_missing_email_booked'] = 'Sie sind für diese Option gebucht; eine fehlende Buchung erklärt die fehlende E-Mail daher nicht.';
$string['agent_booking_diagnose_reason_missing_email_booked_other'] = 'Die ausgewählte Person ist für diese Option gebucht; eine fehlende Buchung erklärt die fehlende E-Mail daher nicht.';
$string['agent_booking_diagnose_reason_missing_email_limitations'] = 'Diese Selbstprüfung kann nicht nachweisen, ob eine E-Mail tatsächlich gesendet oder zugestellt wurde.';
$string['agent_booking_diagnose_reason_missing_email_manager_check'] = 'Bei Bedarf kann eine verantwortliche Person Mailvorlagen, Regeln und die geplante Mail-Warteschlange prüfen.';
$string['agent_booking_diagnose_reason_missing_email_not_booked'] = 'Sie sind für diese Option derzeit nicht gebucht.';
$string['agent_booking_diagnose_reason_missing_email_not_booked_other'] = 'Die ausgewählte Person ist für diese Option derzeit nicht gebucht.';
$string['agent_booking_diagnose_reason_missing_email_waitinglist'] = 'Sie stehen auf der Warteliste, wodurch andere Benachrichtigungen als bei einer bestätigten Buchung möglich sind.';
$string['agent_booking_diagnose_reason_missing_email_waitinglist_other'] = 'Die ausgewählte Person steht auf der Warteliste, wodurch andere Benachrichtigungen als bei einer bestätigten Buchung möglich sind.';
$string['agent_booking_diagnose_reason_none'] = 'Aus dem aktuellen Buchungsstatus konnte kein konkreter Blockierungsgrund abgeleitet werden.';
$string['agent_booking_diagnose_reason_not_enrolled'] = 'Sie sind nicht in den Kurs eingeschrieben, der diese Buchungsaktivität enthält. Das ist ein wichtiges Signal, aber nicht immer allein ein Blockierungsgrund.';
$string['agent_booking_diagnose_reason_not_enrolled_concrete'] = 'Konkreter Zustand: Benutzer (id={$a}) ist nicht im Kurs eingeschrieben. Admin-Aktion: Vor einer finalen Schlussfolgerung zunächst Options-Bedingungen und Capability-Setup prüfen.';
$string['agent_booking_diagnose_reason_not_enrolled_other'] = 'Die ausgewählte Person ist nicht in den Kurs eingeschrieben, der diese Buchungsaktivität enthält. Das ist ein wichtiges Signal, aber nicht immer allein ein Blockierungsgrund.';
$string['agent_booking_diagnose_reason_not_enrolled_supplementary'] = 'Ergänzender Hinweis: Eine fehlende Kurseinschreibung bedeutet nicht zwingend, dass eine Buchung unmöglich ist.';
$string['agent_booking_diagnose_reason_option_hidden_from_list'] = 'Diese Buchungsoption ist aus der Buchungsliste ausgeblendet (invisible = 2), kann aber über einen direkten Link aufgerufen werden.';
$string['agent_booking_diagnose_reason_option_hidden_from_list_concrete'] = 'Konkrete Einstellung: booking_options.invisible = 2. Die Option ist per Direktlink weiterhin buchbar – die Buchung selbst wird dadurch nicht blockiert.';
$string['agent_booking_diagnose_reason_option_invisible'] = 'Diese Buchungsoption ist auf unsichtbar gestellt und für normale Nutzer:innen nicht sichtbar.';
$string['agent_booking_diagnose_reason_option_invisible_concrete'] = 'Konkrete Einstellung: booking_options.invisible = 1. Admin-Aktion: Die Option in den Buchungsoptionseinstellungen auf "sichtbar" stellen.';
$string['agent_booking_diagnose_reason_option_invisible_other'] = 'Die ausgewählte Buchungsoption ist auf unsichtbar gestellt und für normale Nutzer:innen nicht sichtbar.';
$string['agent_booking_diagnose_reason_rules_mail_expired'] = 'Sie haben gebucht, nachdem die Regel(n) für die Buchungsbestätigung am {$a->date} aufgehört hatte(n) zu gelten, deshalb wurde keine Bestätigung verschickt: {$a->names}.';
$string['agent_booking_diagnose_reason_rules_mail_expired_concrete'] = 'Konkrete Einstellung: in den Einstellungen der Regel steht "{$a->setting}" auf {$a->days} Tag(en), gezählt ab dem Ende der Buchungsoption ({$a->end}). Admin-Aktion: den Wert erhöhen oder das Feld leer lassen, damit die Regel weiter gilt. Eine übersprungene Mail wird nicht automatisch nachgeschickt.';
$string['agent_booking_diagnose_reason_rules_mail_expired_now'] = 'Die Regel(n) für die Buchungsbestätigung gelten seit {$a->date} nicht mehr, eine jetzt gemachte Buchung wird daher nicht bestätigt: {$a->names}.';
$string['agent_booking_diagnose_reason_rules_mail_expired_other'] = 'Die ausgewählte Person hat gebucht, nachdem die Regel(n) für die Buchungsbestätigung am {$a->date} aufgehört hatte(n) zu gelten, deshalb wurde keine Bestätigung verschickt: {$a->names}.';
$string['agent_booking_diagnose_reason_rules_mail_skipped'] = 'Die Regel-Einstellung dieser Option hat die Regel(n) abgeschaltet, die Ihnen die Mail geschickt hätte(n): {$a}.';
$string['agent_booking_diagnose_reason_rules_mail_skipped_concrete'] = 'Konkrete Einstellung: in den Einstellungen der Option, Abschnitt "Regeln", steht "{$a->setting}" auf "{$a->mode}". Admin-Aktion: die genannte(n) Regel(n) dort in die Auswahl aufnehmen oder die Einstellung so ändern, dass die Regeln wieder greifen.';
$string['agent_booking_diagnose_reason_rules_mail_skipped_other'] = 'Die Regel-Einstellung dieser Option hat die Regel(n) abgeschaltet, die der ausgewählten Person die Mail geschickt hätte(n): {$a}.';
$string['agent_booking_diagnose_reason_rules_othermail_expired'] = '{$a} weitere Mail-Regel(n) dieser Option gelten nicht mehr, weil ihr Zeitfenster nach dem Ende der Option abgelaufen ist - keine davon hätte aber eine Buchungsbestätigung verschickt.';
$string['agent_booking_diagnose_reason_rules_othermail_skipped'] = 'Die Regel-Einstellung dieser Option hat außerdem {$a} weitere Mail-Regel(n) abgeschaltet, von denen aber keine auf eine Buchung reagiert - keine davon hätte eine Buchungsbestätigung verschickt.';
$string['agent_booking_diagnose_reason_status_booked'] = 'Sie haben für diese Option bereits eine bestätigte Buchung.';
$string['agent_booking_diagnose_reason_status_booked_other'] = 'Die ausgewählte Person hat für diese Option bereits eine bestätigte Buchung.';
$string['agent_booking_diagnose_reason_status_notbooked'] = 'Für Sie existiert derzeit kein Buchungseintrag für diese Option.';
$string['agent_booking_diagnose_reason_status_notbooked_other'] = 'Für die ausgewählte Person existiert derzeit kein Buchungseintrag für diese Option.';
$string['agent_booking_diagnose_reason_status_notifylist'] = 'Sie stehen auf der Benachrichtigungsliste, sind aber nicht gebucht.';
$string['agent_booking_diagnose_reason_status_notifylist_other'] = 'Die ausgewählte Person steht auf der Benachrichtigungsliste, ist aber nicht gebucht.';
$string['agent_booking_diagnose_reason_status_reserved'] = 'Sie haben derzeit nur eine Reservierung, aber keine bestätigte Buchung.';
$string['agent_booking_diagnose_reason_status_reserved_other'] = 'Die ausgewählte Person hat derzeit nur eine Reservierung, aber keine bestätigte Buchung.';
$string['agent_booking_diagnose_reason_status_waitinglist'] = 'Sie stehen für diese Option aktuell auf der Warteliste.';
$string['agent_booking_diagnose_reason_status_waitinglist_other'] = 'Die ausgewählte Person steht für diese Option aktuell auf der Warteliste.';
$string['agent_booking_diagnose_required_question'] = 'Das Feld "question" ist für diagnose_booking_issue erforderlich.';
$string['agent_booking_diagnose_rules_more'] = 'und {$a} weitere';
$string['agent_booking_diagnose_user_enrolled_courses'] = 'Moodle-Kurse ({$a->count}): {$a->list}.';
$string['agent_booking_diagnose_user_notfound'] = 'Ich konnte die gemeinte Person nicht identifizieren. Bitte geben Sie den genauen Namen, die E-Mail oder die Nutzer-ID an.';
$string['agent_booking_diagnose_user_optionquery_unresolved'] = 'Ich konnte "{$a}" keiner eindeutigen Buchungsoption zuordnen und zeige daher die Übersicht aller Buchungen. Geben Sie den genauen Optionstitel oder die Options-ID an, um die Diagnose zu fokussieren.';
$string['agent_booking_diagnose_user_report_option'] = 'Buchungsdiagnose für "{$a->option}": Aktueller Status ist "{$a->status}".';
$string['agent_booking_diagnose_user_report_overview'] = 'Buchungsübersicht: {$a->booked} aktive Buchung(en), {$a->completed} abgeschlossen.';
$string['agent_booking_diagnose_user_required'] = 'Wessen Buchung soll ich prüfen? Bitte geben Sie einen Namen, eine E-Mail oder eine Nutzer-ID an.';
$string['agent_booking_diagnosed_user_label'] = 'Diagnostizierte Person';
$string['agent_booking_enrolledincoursequery_required'] = 'Bitte geben Sie enrolledincoursequery an, um den Kurs zu identifizieren.';
$string['agent_booking_hascompetencyquery_required'] = 'Bitte geben Sie hascompetencyquery an.';
$string['agent_booking_invalid_course_module'] = 'Ungültiges Kursmodul.';
$string['agent_booking_list_option_properties_found'] = '{$a} Buchungsoptions-Eigenschaft(en) gefunden.';
$string['agent_booking_location_entity_ambiguous'] = 'Mehrere Orte dieser Website passen zu „{$a}".';
$string['agent_booking_location_entity_not_found'] = 'Der Ort „{$a}" ist keiner der auf dieser Website angelegten Orte (Entities).';
$string['agent_booking_location_entity_question'] = 'Welcher der vorhandenen Orte soll für „{$a}" verwendet werden?';
$string['agent_booking_missing_target_activity'] = 'Diese Aktion braucht eine Ziel-Buchungsaktivität. Bitte sagen Sie mir, für welche Buchungsaktivität (und welchen Kurs) sie gelten soll.';
$string['agent_booking_no_instance_facts'] = '(cmid: {$a->cmid}, Optionen: {$a->options})';
$string['agent_booking_no_instance_in_course_choose'] = 'Der Kurs "{$a}" hat mehrere Buchungsaktivitäten. Welche meinen Sie?';
$string['agent_booking_no_instance_in_scope'] = 'Im aktuellen Kontext (z. B. Dashboard) gibt es keine Buchungsaktivität. Bitte sagen Sie mir, welchen Kurs oder welche Buchungsaktivität Sie meinen.';
$string['agent_booking_no_instance_in_scope_courses'] = 'Im aktuellen Kontext gibt es keine Buchungsaktivität — hier können Sie buchen:';
$string['agent_booking_no_instance_more'] = '…und {$a} weitere Buchungsaktivitäten.';
$string['agent_booking_no_instance_totals'] = 'Insgesamt sehen Sie {$a->options} Buchungsoptionen in {$a->instances} Buchungsaktivitäten.';
$string['agent_booking_no_matching_options_to_update'] = 'Keine passenden Buchungsoptionen zum Aktualisieren gefunden.';
$string['agent_booking_no_valid_course_enrolled'] = 'Kein gültiger Kurs für enrolledincoursequery gefunden.';
$string['agent_booking_option_choose_from_candidates'] = 'Die Buchungsoptionen dieser Aktivität sind aufgeführt (Namenstreffer zuerst, dann sichtbare): wählen Sie die passende Option über ihre id; nur wenn keine passt, fragen Sie den Nutzer.';
$string['agent_booking_option_miss_choose_listed'] = 'Keine Buchungsoption dieser Aktivität passt zu diesem Namen. Welche der aufgeführten Optionen meinen Sie?';
$string['agent_booking_option_query_notfound_anywhere'] = 'Keine Buchungsoption passt auf „{$a}". Bitte nennen Sie einen anderen Titel — oder sagen Sie mir, in welcher Buchungsaktivität ich suchen soll.';
$string['agent_booking_option_resolve_settings_failed'] = 'Buchungsoptionseinstellungen für optionid {$a} konnten nicht aufgelöst werden.';
$string['agent_booking_option_several_choose_listed'] = 'Mehrere Buchungsoptionen dieser Aktivität passen zu diesem Namen. Welche der aufgeführten Optionen meinen Sie?';
$string['agent_booking_option_target_ambiguous'] = 'Die Option „{$a}" existiert in mehreren Buchungsaktivitäten. Bitte sagen Sie mir, für welche Aktivität sie gelten soll (oder verwenden Sie die Options-ID). Kandidaten:';
$string['agent_booking_optionfield_capability_required'] = 'Dafür brauchen Sie die Berechtigung, Buchungsoptionsfelder zu verwalten.';
$string['agent_booking_optionfield_created'] = 'Das Buchungsoptionsfeld "{$a}" wurde angelegt.';
$string['agent_booking_optionfield_list_found'] = '{$a} Buchungsoptionsfeld(er) gefunden.';
$string['agent_booking_optionfield_list_one'] = 'Konfiguration des Buchungsoptionsfelds "{$a}".';
$string['agent_booking_optionfield_name_required'] = 'Das Feld braucht einen Anzeigenamen.';
$string['agent_booking_optionfield_not_found'] = 'Es gibt kein Buchungsoptionsfeld "{$a}".';
$string['agent_booking_optionfield_not_found_question'] = 'Ich finde kein Buchungsoptionsfeld "{$a}". Welches vorhandene Feld meinen Sie, oder soll ich es neu anlegen?';
$string['agent_booking_optionfield_select_options_required'] = 'Das Feld "{$a}" ist eine Auswahlliste und braucht daher die auswählbaren Werte. Welche Werte sollen zur Verfügung stehen?';
$string['agent_booking_optionfield_shortname_invalid'] = 'Der Kurzname darf nur Kleinbuchstaben, Ziffern und Unterstriche enthalten.';
$string['agent_booking_optionfield_shortname_required'] = 'Das Feld braucht einen Kurznamen.';
$string['agent_booking_optionfield_shortname_reserved'] = '"{$a}" ist bereits der Name einer Eigenschaft der Buchungsoption, ein Feld mit diesem Kurznamen würde sie verdecken. Welchen anderen Kurznamen soll das Feld bekommen?';
$string['agent_booking_optionfield_shortname_taken'] = 'Ein Buchungsoptionsfeld mit dem Kurznamen "{$a}" gibt es bereits. Soll dieses geändert werden, oder welchen anderen Kurznamen soll das neue Feld bekommen?';
$string['agent_booking_optionfield_target_required'] = 'Bitte sagen Sie, welches Buchungsoptionsfeld geändert werden soll.';
$string['agent_booking_optionfield_type_required'] = 'Das Feld braucht einen Typ.';
$string['agent_booking_optionfield_type_unknown'] = 'Der Feldtyp "{$a->type}" ist auf dieser Website nicht installiert. Verfügbar sind: {$a->installed}. Welcher davon soll verwendet werden?';
$string['agent_booking_optionfield_updated'] = 'Das Buchungsoptionsfeld "{$a}" wurde geändert.';
$string['agent_booking_optionfield_value_invalid'] = 'Das Feld "{$a->field}" kann den Wert "{$a->value}" nicht annehmen. Mögliche Werte: {$a->allowed}.';
$string['agent_booking_optionfield_value_question'] = 'Welchen Wert soll das Feld "{$a->field}" bekommen: {$a->allowed}?';
$string['agent_booking_previouslybookedquery_resolve_failed'] = 'previouslybookedquery konnte nicht aufgelöst werden.';
$string['agent_booking_price_negative'] = 'Preis für Kategorie "{$a}" darf nicht negativ sein.';
$string['agent_booking_price_not_numeric'] = 'Preis für Kategorie "{$a}" muss numerisch sein.';
$string['agent_booking_pricecat_created'] = 'Preiskategorie "{$a}" wurde erstellt.';
$string['agent_booking_pricecat_defaultvalue_nonnegative'] = 'Der Standardwert darf nicht negativ sein.';
$string['agent_booking_pricecat_defaultvalue_numeric'] = 'Der Standardwert muss eine Zahl sein.';
$string['agent_booking_pricecat_duplicate_user_question'] = 'Eine Preiskategorie mit diesem Bezeichner existiert bereits. Möchten Sie trotzdem eine weitere mit demselben Bezeichner anlegen?';
$string['agent_booking_pricecat_identifier_invalid'] = 'Der Bezeichner darf nur Buchstaben, Zahlen, Bindestriche oder Unterstriche enthalten.';
$string['agent_booking_pricecat_identifier_required'] = 'Bitte geben Sie einen eindeutigen Bezeichner für die Preiskategorie an.';
$string['agent_booking_prices_empty'] = 'Feld "prices" muss mindestens ein Kategorie-Wert-Paar enthalten.';
$string['agent_booking_prices_not_object'] = 'Feld "prices" muss eine Objektzuordnung sein, z.B. {"default": 10, "student": 20}.';
$string['agent_booking_resolve_user_ambiguous'] = 'Mehrere Nutzer:innen wurden gefunden: {$a}. Bitte geben Sie eine spezifischere Nutzerabfrage an (z. B. mit E-Mail oder Nutzer-ID).';
$string['agent_booking_resolve_user_ambiguous_choose'] = 'Mehrere Personen passen. Welche ist gemeint?';
$string['agent_booking_resolve_user_no_match'] = 'Keine Nutzerin/kein Nutzer passt zur Nutzerabfrage "{$a}".';
$string['agent_booking_resolve_user_query_required'] = 'Bitte geben Sie eine Nutzerabfrage zur Identifikation der Person an.';
$string['agent_booking_resolve_user_reference_unresolved'] = 'Die Personenangabe konnte nicht aus dem Gespräch übernommen werden. Bitte nennen Sie die Person noch einmal mit Name oder E-Mail-Adresse.';
$string['agent_booking_rules_change_required'] = 'Was soll an der Regel „{$a}“ geändert werden?';
$string['agent_booking_rules_choose_from_candidates'] = 'Die vorhandenen Regeln sind aufgelistet (aktueller Kontext zuerst, systemweite Regeln enthalten): wählen Sie die gemeinte Regel über ihre id oder fragen Sie den Nutzer, welche gemeint ist.';
$string['agent_booking_rules_choose_template'] = 'Die vorhandenen Vorlagen sind mit ihrer Wirkung aufgeführt (Regeltyp, auslösendes Ereignis, Empfänger, Datumsfeld, Standardtage), Namenstreffer zuerst: wählen Sie die gemeinte Vorlage über ihre id oder fragen Sie den Nutzer, welche gemeint ist. Eine vom Nutzer genannte Anzahl Tage ersetzt die Standardtage.';
$string['agent_booking_rules_created_rule_load_failed'] = 'Regel wurde erstellt, konnte aber nicht geladen werden.';
$string['agent_booking_rules_current_mail_text'] = 'Sie versendet derzeit den Betreff „{$a->subject}“ mit diesem Text: {$a->body}';
$string['agent_booking_rules_days_not_applicable'] = 'Die gewählte Vorlage hat kein Modell „Tage vor einem Datum“, die Tagesangabe kann daher nicht übernommen werden. Bitte eine Erinnerungs-Vorlage wählen oder die Tage weglassen.';
$string['agent_booking_rules_mail_text_not_applicable'] = 'Die Regel „{$a}“ versendet keine E-Mail und hat daher keinen Betreff und keinen Text, der geändert werden kann.';
$string['agent_booking_rules_multiple_rules_match'] = 'Mehrere Regeln passen. Bitte ruleid angeben.';
$string['agent_booking_rules_multiple_templates_match'] = 'Mehrere Templates passen. Bitte konkreter werden oder templateid angeben.';
$string['agent_booking_rules_no_matching_rule'] = 'Keine passende Regel gefunden.';
$string['agent_booking_rules_no_rule_named'] = 'Es wurde keine Regel genannt.';
$string['agent_booking_rules_no_rules_in_context'] = 'Keine Buchungsregeln im aktuellen Kontext gefunden. Nennen Sie die Buchungsaktivität, in der ich suchen soll — oder die genaue Regel-ID.';
$string['agent_booking_rules_no_template_named'] = 'Es wurde keine Vorlage genannt.';
$string['agent_booking_rules_no_templates_available'] = 'Keine Rule-Templates verfuegbar.';
$string['agent_booking_rules_only_current_context_editable'] = 'Nur Regeln des aktuellen Buchungskontexts duerfen bearbeitet werden.';
$string['agent_booking_rules_only_predefined_templates_allowed'] = 'Nur vordefinierte Templates (negative IDs) sind erlaubt.';
$string['agent_booking_rules_only_predefined_templates_supported'] = 'Es werden nur vordefinierte Templates (negative IDs) unterstuetzt.';
$string['agent_booking_rules_provide_ruleid_or_query'] = 'Bitte ruleid oder rulequery angeben.';
$string['agent_booking_rules_provide_templateid_or_query'] = 'Bitte Template-ID oder Template-Suchbegriff angeben.';
$string['agent_booking_rules_rule_data_prepare_failed'] = 'Regeldaten konnten nicht vorbereitet werden.';
$string['agent_booking_rules_rule_not_found'] = 'Regel wurde nicht gefunden.';
$string['agent_booking_rules_ruleid_not_found_in_context'] = 'Regel-ID wurde im aktuellen Kontext nicht gefunden.';
$string['agent_booking_rules_saved_rule_not_determined'] = 'Regel wurde gespeichert, konnte aber nicht eindeutig ermittelt werden.';
$string['agent_booking_rules_template_data_prepare_failed'] = 'Template-Daten konnten nicht vorbereitet werden.';
$string['agent_booking_rules_template_load_failed'] = 'Template konnte nicht geladen werden.';
$string['agent_booking_rules_templateid_not_found'] = 'Template-ID wurde nicht gefunden.';
$string['agent_booking_rules_updated_rule_load_failed'] = 'Regel wurde aktualisiert, konnte aber nicht geladen werden.';
$string['agent_booking_search_options_query_must_be_string'] = 'Die Suchanfrage muss ein Textwert sein.';
$string['agent_booking_teacher_no_email'] = 'Aufgelöster Lehrender hat keine E-Mail-Adresse. Bitte teacheremail direkt angeben.';
$string['agent_booking_unknown_price_categories'] = 'Unbekannte Preiskategorie(n): {$a->unknown}. Vorhandene Kategorien: {$a->existing}.';
$string['agent_booking_unknown_task'] = 'Unbekannte Aufgabe "{$a}".';
$string['agent_booking_update_option_invalid_optionid'] = 'Die angegebene Options-ID {$a} gehört nicht zu dieser Buchungsinstanz.';
$string['agent_booking_update_option_invalid_optionid_question'] = 'Die Options-ID {$a} ist nicht gültig. Bitte geben Sie eine andere Options-ID oder einen Optionstitel an.';
$string['agent_booking_update_option_missing_preview_context'] = 'Der vorherige Vorschau-Kontext ist nicht mehr verfügbar.';
$string['agent_booking_update_option_missing_preview_question'] = 'Bitte geben Sie erneut an, welche Buchungsoption aktualisiert werden soll (Optionstitel oder Options-ID).';
$string['agent_booking_update_option_missing_target'] = 'Bitte geben Sie an, welche Buchungsoption aktualisiert werden soll.';
$string['agent_booking_update_option_no_sessions_to_shift'] = 'Diese Option hat noch keine Termine, daher lässt sich nichts verschieben. Welchen Termin soll sie bekommen?';
$string['agent_booking_update_option_resolution_ambiguous_question'] = 'Mehrere Buchungsoptionen passen. Welche soll ich aktualisieren? Bitte geben Sie den exakten Titel oder die Options-ID an.';
$string['agent_booking_update_option_resolution_failed_question'] = 'Ich konnte diese Buchungsoption nicht auflösen. Bitte geben Sie einen spezifischeren Optionstitel oder eine Options-ID an.';
$string['agent_booking_update_option_which_option_question'] = 'Welche Buchungsoption soll ich aktualisieren? Bitte geben Sie Optionstitel oder Options-ID an.';
$string['agent_booking_update_permission_check_failed'] = 'Die Berechtigung für dieses Update konnte im aktuellen Buchungskontext nicht geprüft werden.';
$string['agent_booking_update_permission_denied_generic'] = 'Sie dürfen ein oder mehrere angeforderte Felder nicht bearbeiten.';
$string['agent_booking_update_permission_denied_groups'] = 'Sie dürfen diese Feldgruppen in diesem Buchungskontext nicht bearbeiten: {$a}.';
$string['agent_booking_user_booked_completion_failed'] = 'Benutzer {$a->userid} gebucht, aber Abschluss-Toggle fehlgeschlagen: {$a->error}.';
$string['agent_booking_user_booked_completion_notonlist'] = 'Nutzer:in {$a} ist gebucht, steht aber nicht auf der Teilnehmerliste der Option, daher konnte der Abschluss nicht gesetzt werden.';
$string['agent_booking_user_booking_booked_users'] = 'Gebuchte Benutzer: {$a}.';
$string['agent_booking_user_booking_failed'] = 'Benutzerbuchung fehlgeschlagen: {$a}.';
$string['agent_booking_user_cannot_book_blocked'] = 'Benutzer {$a->userid} kann aufgrund von Blockierbedingungen nicht gebucht werden: {$a->conditions} {$a->followup}';
$string['agent_booking_user_cannot_book_error'] = 'Benutzer {$a->userid} konnte nicht gebucht werden: {$a->message}.';
$string['agent_booking_user_cannot_book_error_rollback'] = 'Benutzer {$a->userid} konnte nicht gebucht werden: {$a->message}. Blockierbedingungen: {$a->conditions} {$a->followup}';
$string['agent_booking_user_cannot_book_hard_block'] = 'Benutzer {$a->userid} kann nicht gebucht werden (harte Blockierung): {$a->descriptions}.';
$string['agent_booking_user_id_no_email'] = 'Benutzer-ID "{$a}" konnte nicht zu einem gültigen Benutzer mit E-Mail aufgelöst werden.';
$string['agent_booking_user_no_email'] = 'Benutzer "{$a}" gefunden, hat aber keine E-Mail-Adresse.';
$string['agent_booking_verify_field_address_failed'] = 'Feld "address" konnte nach dem Speichern nicht bestätigt werden. Angefordert: "{$a->requested}", gespeichert: "{$a->actual}".';
$string['agent_booking_verify_field_description_failed'] = 'Feld "description" konnte nach dem Speichern nicht bestätigt werden. Der angeforderte Text wurde in der gespeicherten Beschreibung nicht gefunden.';
$string['agent_booking_verify_field_headerimage_failed'] = 'Das Header-Bild konnte nach dem Speichern nicht bestätigt werden. Es wurde ein Bild angefordert, aber die Option hat kein gespeichertes Header-Bild. Versuche es erneut oder bitte den Nutzer, das Bild erneut hochzuladen.';
$string['agent_booking_verify_field_location_failed'] = 'Feld "location" konnte nach dem Speichern nicht bestätigt werden. Angefordert: "{$a->requested}", gespeichert: "{$a->actual}". Wenn local_entities aktiv ist, bedeutet dies normalerweise, dass noch keine passende Entität vorhanden ist. Legen Sie die Entität zuerst an und führen Sie booking.update_option erneut mit demselben Ort aus.';
$string['agent_booking_verify_field_maxanswers_failed'] = 'Feld "maxanswers" konnte nach dem Speichern nicht bestätigt werden. Angefordert: "{$a->requested}", gespeichert: "{$a->actual}".';
$string['agent_booking_verify_field_maxoverbooking_failed'] = 'Feld "maxoverbooking" konnte nach dem Speichern nicht bestätigt werden. Angefordert: "{$a->requested}", gespeichert: "{$a->actual}".';
$string['agent_booking_verify_field_optionfield_failed'] = 'Das Feld "{$a->field}" enthält "{$a->actual}" statt "{$a->requested}".';
$string['agent_booking_verify_field_text_failed'] = 'Feld "text" konnte nach dem Speichern nicht bestätigt werden. Angefordert: "{$a->requested}", gespeichert: "{$a->actual}".';
$string['agent_booking_verify_field_ticketdesign_failed'] = 'Das Feld „ticketdesign“ konnte nach dem Speichern nicht bestätigt werden. Angefordert „{$a->requested}“, gespeichert „{$a->actual}“.';
$string['agent_booking_waitinglist_nothing_blocking'] = 'Es blockiert nichts die Warteliste: Die Option hat eine Warteliste, kein globaler Schalter ist aus und kein optionsspezifisches Gate greift. Die Platz- und Wartelistenzahlen zeigen, ob eine Reduktion gewirkt hat.';
$string['agent_booking_waitinglist_reason_aftercoursestart'] = 'Die Einstellung "Automatisches Nachrücken von der Warteliste nach Beginn einer Buchungsoption deaktivieren" ist aktiv und diese Option hat bereits begonnen, daher rückt niemand mehr nach.';
$string['agent_booking_waitinglist_reason_keepusersbooked'] = 'Die Einstellung "Benutzer bei Reduktion der Plätze gebucht lassen" (keepusersbookedonreducingmaxanswers) ist aktiv - beim Verringern der Plätze bleiben also alle gebucht und die Option bleibt einfach überbucht. Hinweis: Diese Einstellung ist standardmäßig AN.';
$string['agent_booking_waitinglist_reason_missingdeleteresponses'] = 'Sie speichern ohne die Berechtigung mod/booking:deleteresponses, die für eine Reduktion nötig ist, um jemanden herabzustufen oder zu entfernen. Ohne sie ändert die Reduktion stillschweigend nichts.';
$string['agent_booking_waitinglist_reason_nowaitinglist'] = 'Diese Option hat keine Warteliste (Plätze begrenzen ist aus oder die maximale Teilnehmerzahl ist 0), es gibt also niemanden zu bewegen.';
$string['agent_booking_waitinglist_reason_optionstarted'] = 'Die Option hat bereits begonnen und die Buchungsinstanz erlaubt keine Buchung nach Kursbeginn ("Buchung nach Beginn erlauben"). Das stoppt die gesamte Wartelisten-Synchronisation, inklusive jeder Herabstufung beim Verringern der Plätze.';
$string['agent_booking_waitinglist_reason_paidoption'] = 'Dies ist eine kostenpflichtige Option. Benutzer, die einen Platz gekauft haben, werden nie automatisch bewegt - sie werden weder auf eine kostenpflichtige Option nachgerückt noch beim Verringern der Plätze herabgestuft oder entfernt.';
$string['agent_booking_waitinglist_reason_turnoffglobal'] = 'Die Einstellung "Warteliste global deaktivieren" (turnoffwaitinglist) ist aktiv, daher synchronisiert die Warteliste überhaupt nicht.';
$string['agent_booking_waitinglist_reason_turnoffglobalconfirmedonly'] = 'Die Einstellung "Warteliste global deaktivieren" (turnoffwaitinglist) ist aktiv. Da diese Option nur nach Bestätigung bucht, rücken bereits bestätigte Buchungen weiterhin nach, sobald ein Platz frei ist. Sonst rückt niemand nach, und niemand wird zurückgestuft oder entfernt.';
$string['agent_booking_waitinglist_reason_waitforconfirmation'] = 'Diese Option verwendet Bestätigungspflicht (waitforconfirmation), wird daher nie automatisch reduziert und Benutzer benötigen eine manuelle Bestätigung, bevor sie nachrücken.';
$string['agent_ticket_feature_disabled'] = 'Eintrittstickets sind auf dieser Website nicht aktiviert. Eine administrierende Person muss zuerst „Eintrittstickets aktivieren“ in den Booking-Website-Einstellungen einschalten.';
$string['agent_ticket_no_design'] = 'Für die Ticket-Einstellungen wird ein Ticket-Design benötigt. Bitte geben Sie mit ticketdesign den Namen der Zertifikatsvorlage an, die als Eintrittsticket verwendet werden soll.';
$string['agent_validation_bookingclosingtime_invalid'] = 'Feld "bookingclosingtime" muss ein gültiger ISO-8601-Zeitstempel oder Unix-Timestamp sein.';
$string['agent_validation_bookingopeningtime_invalid'] = 'Feld "bookingopeningtime" muss ein gültiger ISO-8601-Zeitstempel oder Unix-Timestamp sein.';
$string['agent_validation_bookusersquery_exclusive'] = 'Bei Verwendung von "bookusersquery" in booking.update_option sind keine Optionsaktualisierungen im selben Befehl erlaubt. Entfernen Sie diese Felder: {$a}.';
$string['agent_validation_bookuserstimebooked_invalid'] = 'Feld "bookuserstimebooked" muss ein gültiger ISO-8601-Zeitstempel oder Unix-Timestamp sein.';
$string['agent_validation_courseendtime_before_starttime'] = '"courseendtime" muss später als "coursestarttime" liegen.';
$string['agent_validation_courseendtime_invalid'] = 'Feld "courseendtime" muss ein gültiger ISO-8601-Zeitstempel oder Unix-Timestamp sein.';
$string['agent_validation_coursestarttime_invalid'] = 'Feld "coursestarttime" muss ein gültiger ISO-8601-Zeitstempel oder Unix-Timestamp sein.';
$string['agent_validation_customformelements_not_array'] = 'Feld "customformelements" muss ein Array sein.';
$string['agent_validation_customformenabled_disabled'] = 'Benutzerdefinierter Formularinhalt kann nicht angegeben werden, wenn customformenabled deaktiviert ist.';
$string['agent_validation_date_end_in_past'] = 'Der angegebene Endzeitpunkt liegt in der Vergangenheit. Bitte bestätigen Sie das gewünschte Datum/die Uhrzeit.';
$string['agent_validation_date_range_label'] = 'Datumsbereich #{$a}: ';
$string['agent_validation_date_start_in_past'] = 'Der angegebene Startzeitpunkt liegt in der Vergangenheit. Bitte bestätigen Sie das gewünschte Datum/die Uhrzeit.';
$string['agent_validation_duration_invalid'] = 'Feld "duration" muss eine positive ganze Zahl (in Sekunden) sein.';
$string['agent_validation_enrolledincohortenabled_disabled'] = 'enrolledincohortquery kann nicht angegeben werden, wenn enrolledincohortenabled deaktiviert ist.';
$string['agent_validation_enrolledincohortoperator_invalid'] = 'Feld "enrolledincohortoperator" muss "OR" oder "AND" sein.';
$string['agent_validation_enrolledincourseenabled_disabled'] = 'enrolledincoursequery kann nicht angegeben werden, wenn enrolledincourseenabled deaktiviert ist.';
$string['agent_validation_enrolledincourseoperator_invalid'] = 'Feld "enrolledincourseoperator" muss "OR" oder "AND" sein.';
$string['agent_validation_hascompetencyenabled_disabled'] = 'hascompetencyquery kann nicht angegeben werden, wenn hascompetencyenabled deaktiviert ist.';
$string['agent_validation_hascompetencyoperator_invalid'] = 'Feld "hascompetencyoperator" muss "OR" oder "AND" sein.';
$string['agent_validation_nooverlappingmode_invalid'] = 'Feld "nooverlappingmode" muss "block" oder "warn" sein.';
$string['agent_validation_optiondates_invalid'] = 'Feld "optiondates" muss mindestens einen gültigen Datumsbereich enthalten.';
$string['agent_validation_optiondatesmode_invalid'] = 'Feld "optiondatesmode" muss entweder "append" oder "replace" sein.';
$string['agent_validation_overrideoperator_invalid'] = 'Feld "{$a}" muss "OR" oder "AND" sein.';
$string['agent_validation_previouslybookedenabled_disabled'] = 'previouslybookedquery kann nicht angegeben werden, wenn previouslybookedenabled deaktiviert ist.';
$string['agent_validation_selectusersenabled_disabled'] = 'selectusersquery kann nicht angegeben werden, wenn selectusersenabled deaktiviert ist.';
$string['agent_validation_userprofile_custom_incomplete'] = 'Für benutzerdefinierte Profilbedingung userprofilecustomfield und userprofilecustomoperator angeben.';
$string['agent_validation_userprofile_standard_incomplete'] = 'Für Standardprofilbedingung userprofilestandardfield und userprofilestandardoperator angeben.';
$string['agent_validation_userprofilecustomoperator2_required'] = 'Feld "userprofilecustomoperator2" ist erforderlich, wenn "userprofilecustomfield2" angegeben ist.';
$string['ai_property_bookuserscompleted'] = 'Nutzer:innen buchen: als abgeschlossen markieren';
$string['ai_property_bookuserstimebooked'] = 'Nutzer:innen buchen: Buchungszeit';
$string['ai_property_bookusersupdateexisting'] = 'Nutzer:innen buchen: bestehende Buchungen aktualisieren';
$string['ai_property_customform'] = 'Bedingung benutzerdefiniertes Formular';
$string['ai_property_customformdeleteinfoscheckboxadmin'] = 'Benutzerdefiniertes Formular: Admin-Löschinfo-Checkbox';
$string['ai_property_customformelements'] = 'Elemente des benutzerdefinierten Formulars';
$string['ai_property_customformjson'] = 'Konfiguration des benutzerdefinierten Formulars';
$string['ai_property_optionid'] = 'ID der Ziel-Buchungsoption';
$string['ai_property_optionquery'] = 'Ziel-Buchungsoption';
$string['ai_property_optionwhen'] = 'Zeitlicher Hinweis zur Ziel-Buchungsoption';
$string['ai_property_selectusers'] = 'Bedingung ausgewählte Nutzer:innen';
$string['ai_property_selflearningcourse'] = 'Selbstlernkurs';
$string['ai_property_suffix_capabilitynotneeded'] = 'Berechtigung nicht erforderlich';
$string['ai_property_suffix_connectsecondfield'] = 'Zweites Feld verbinden';
$string['ai_property_suffix_deleteinfoscheckboxadmin'] = 'Admin-Löschinfo-Checkbox';
$string['ai_property_suffix_elements'] = 'Elemente';
$string['ai_property_suffix_enabled'] = 'Aktiviert';
$string['ai_property_suffix_field'] = 'Feld';
$string['ai_property_suffix_field2'] = 'Zweites Feld';
$string['ai_property_suffix_json'] = 'Konfiguration';
$string['ai_property_suffix_mode'] = 'Modus';
$string['ai_property_suffix_operator'] = 'Operator';
$string['ai_property_suffix_operator2'] = 'Zweiter Operator';
$string['ai_property_suffix_override'] = 'Ueberschreibung';
$string['ai_property_suffix_overrideconditionids'] = 'IDs für Ueberschreibungsbedingungen';
$string['ai_property_suffix_overrideoperator'] = 'Ueberschreibungsoperator';
$string['ai_property_suffix_query'] = 'Abfrage';
$string['ai_property_suffix_requirecompletion'] = 'Abschluss erforderlich';
$string['ai_property_suffix_sqlfilter'] = 'SQL-Filter';
$string['ai_property_suffix_value'] = 'Wert';
$string['ai_property_suffix_value2'] = 'Zweiter Wert';
$string['ai_property_teacheremail'] = 'E-Mail der Lehrperson';
$string['ai_property_teacherquery'] = 'Lehrperson';
$string['ai_property_userprofilecustom'] = 'Bedingung benutzerdefiniertes Profilfeld';
$string['ai_property_userprofilestandard'] = 'Bedingung Standard-Profilfeld';
$string['alertrecalculate'] = '<b>Vorsicht!</b> Alle Preise der Instanz werden mit der eingetragenen Formel neu berechnet und alle alten Preise werden überschrieben.';
$string['allbookingoptions'] = 'Nutzer:innen für alle Buchungsoptionen herunterladen';
$string['allchangessaved'] = 'Alle Änderungen wurden gespeichert.';
$string['allcohortsmustbefound'] = 'Zugehörigkeit zu allen globalen Gruppen';
$string['allcomments'] = 'Jede/r kann kommentieren';
$string['allcompetenciesmustbefound'] = 'Nutzer:in muss all diese Kompetenzen haben';
$string['allcoursesmustbefound'] = 'Alle Kurse müssen gebucht sein';
$string['allmailssend'] = 'Alle Benachrichtigungen wurden erfolgreich versandt!';
$string['allmoodleusers'] = 'Alle Nutzer:innen dieser Website';
$string['alloptionsinreport'] = 'Report über alle Buchungen einer Instanz <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['alloptionsinreportdesc'] = 'Der Report einer Buchungsoption beinhaltet alle Buchungen der ganzen Instanz';
$string['alloptionsmustbebooked'] = 'Alle ausgewählten Buchungsoptionen müssen gebucht sein';
$string['allowbookingafterstart'] = 'Buchen nach Kursbeginn erlauben';
$string['allowbookingafterstart_help'] = 'Gilt nicht für Slot-Buchungen.';
$string['allowoverbooking'] = 'Überbuchen erlauben';
$string['allowoverbookingheader'] = 'Buchungsoptionen überbuchen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['allowoverbookingheader_desc'] = 'Berechtigten Nutzer:innen erlauben, Kurse zu überbuchen.
 (Achtung: Dies kann zu unerwünschtem Verhalten führen. Nur aktivieren, wenn wirklich benötigt.)';
$string['allowtobookagainafter'] = 'Erneute Buchung erlauben nach:';
$string['allowupdate'] = 'Buchungen dürfen gelöscht/aktualisiert werden';
$string['allowupdatedays'] = 'Tage vor Referenzdatum';
$string['allratings'] = 'Jede/r kann bewerten';
$string['allteachers'] = 'Alle Trainer:innen';
$string['allteacherspagebookinginstances'] = 'Auf der "Alle Trainer:innen"-Seite nur Trainer:innen aus den folgenden Buchungsintanzen anzeigen. (Wählen Sie "Keine Auswahl", um ALLE Trainer:innen anzuzeigen.)';
$string['allusercertificates'] = 'Zertifikate des Users';
$string['allusersbooked'] = 'Alle {$a} Nutzer:innen wurden erfolgreich für diese Buchungsoption gebucht.';
$string['alreadybooked'] = 'Bereits gebucht';
$string['alreadyonlist'] = 'Sie werden benachrichtigt';
$string['alreadypassed'] = 'Bereits vergangen';
$string['always'] = 'Immer';
$string['alwaysbookanyone'] = 'Immer jeden buchen';
$string['alwaysbookanyone_desc'] = 'Dies setzt lediglich die automatische Umschaltung auf der Seite so, dass Sie auch Benutzer buchen können, die nicht für den jeweiligen Kurs eingeschrieben sind. Es ändert keine Berechtigungen – nur wenn die Benutzer tatsächlich das Recht haben, können sie jeden buchen.';
$string['alwaysbookanyonealert'] = 'Sie haben Buchung mit der Einstellung <a href="{$a}" target="_blank">booking | alwaysbookanyone</a> so konfiguriert, dass immer alle Nutzer:innen aller Kurse gebucht werden können.';
$string['alwaysshowlinkondetailspage'] = 'Immer den Link zur Buchungsoption auf der Kursseite anzeigen';
$string['alwaysshowlinkondetailspage_desc'] = 'Die Detailseite kann über den Link im Titel oder das Header-Bild erreicht werden. Aber dies wird einen zusätzlichen Button hinzufügen.';
$string['and'] = 'und';
$string['andotherfield'] = "UND weiteres Feld";
$string['annotation'] = 'Interne Anmerkung';
$string['answer'] = "Antwort";
$string['answered'] = 'Beantwortet';
$string['answerscount'] = "Anzahl";
$string['appearancesettings'] = 'Darstellung <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['appearancesettings_desc'] = 'Passen Sie die Darstellung des Buchungsplugins an.';
$string['appendnotes'] = 'An bestehende Anmerkungen anhängen';
$string['appendnotes_help'] = 'Wenn aktiviert, wird der Text in einer neuen Zeile unter der bestehenden Anmerkung jeder ausgewählten Zeile ergänzt. Wenn deaktiviert, werden die bestehenden Anmerkungen aller ausgewählten Zeilen durch den Text ersetzt.';
$string['apply'] = 'Anwenden';
$string['applybookingrules'] = 'Buchungsregeln anwenden';
$string['applytosubbookings'] = 'Preisfaktor auch auf Zusatzbuchungen anwenden';
$string['applytosubbookings_help'] = 'Wenn aktiviert, ändert der Preisfaktor auch die Preise der Zusatzbuchungen (z.B. zusätzliche Artikel oder weitere Personen) der Buchungsoptionen dieser Kampagne. Wenn nicht aktiviert, wird nur der Preis der Buchungsoption selbst geändert.';
$string['applyunitfactor'] = 'Einheitenfaktor anwenden';
$string['applyunitfactor_desc'] = 'Wenn diese Einstellung aktiviert ist, wird die Länge der oben gesetzten Unterrichtseinheiten (z.B. 45 min) zur Berechnung der Anzahl der Einheiten
 herangezogen und als Faktor für die Preisformel verwendet. Beispiel: Eine Buchungsoption hat die Terminserie "Mo, 15:00 - 16:30". Sie dauert also 2 UE von
 jeweils 45 min. Auf die Preisformel wird also der Einheitenfaktor von 2 angewendet. (Einheitenfaktor wird nur bei vorhandener Preisformel angewendet.)';
$string['applyuserwhobookedcheckbox'] = 'Ja, ich buche das Training auch für mich selbst (und verbrauche einen der angegebenen Plätze).';
$string['approvalbytrainer'] = "Bestätigung durch Lehrende im Kurs";
$string['approvalsettings'] = "Bestätigungsworkflows";
$string['approvalsettings_desc'] = "Booking unterstützt verschiedene Bestätigungsprozesse, wenn Nutzer:innen sich ihre Buchungen bestätigen lassen müssen. Im Standardprozess können Trainer:innen die Anfragen über die Warteliste bestätigen. Andere Prozesse können über Bookingextension Subplugins nachgeladen werden.";
$string['approvalworkflows'] = 'Bestätigungsworkflows';
$string['approvalworkflows_desc'] = 'Wählen Sie einen oder mehrere Bestätigungsworkflows aus. In den Buchungsoptionen können je nach Auswahl die genauen Verhalten eingestellt werden.';
$string['areyousure:book'] = 'Nochmal klicken, um die Buchung zu bestätigen';
$string['areyousure:bookconfirmation'] = 'Nochmal klicken, um die Buchung auf Warteliste zu bestätigen';
$string['areyousure:cancel'] = 'Nochmal klicken, um die Buchung zu stornieren';
$string['asglobaltemplate'] = 'Als globale Vorlage hinzufügen';
$string['askforconfirmationheader'] = '<i class="fa fa-fw fa-lock" aria-hidden="true"></i>&nbsp;Buchen nur nach Bestätigung';
$string['assesstimefinish'] = 'Ende der Bewertungsperiode';
$string['assesstimestart'] = 'Start der Bewertungsperiode';
$string['assigncompetency'] = 'Weise kompetenzen zu';
$string['assignteachers'] = 'Lehrer:innen zuweisen:';
$string['associatedcourse'] = 'Dazu gehörender Kurs';
$string['astemplate'] = 'Als Vorlage in diesem Kurs hinzufügen';
$string['attachedfiles'] = 'Dateianhänge';
$string['attachment'] = 'Angehängte Dateien';
$string['autcrheader'] = '[VERALTET] Automatisches Erstellen von Buchungsoptionen';
$string['autcrwhatitis'] = 'If this option is enabled it automatically creates a new booking option and assigns
 a user as booking manager / teacher to it. Users are selected based on a custom user profile field value.';
$string['autocreateoption:connectedcourselocked'] = 'Diese Buchungsoption wurde automatisch für den Kurs "{$a}" erstellt. Sie kann nur mit diesem Kurs oder mit keinem Kurs verknüpft werden, sonst könnte die Synchronisation der Kurseinschreibungen Nutzer:innen dauerhaft gebucht und eingeschrieben lassen. Um einen anderen Kurs zu verwenden, duplizieren Sie die Buchungsoption.';
$string['autocreateoption:syncnow'] = 'Verknüpften Kursbereich jetzt synchronisieren';
$string['autocreateoption:syncnow:button'] = 'Jetzt synchronisieren';
$string['autocreateoption:syncnow:confirm'] = 'Der Kursbereich "{$a->category}" enthält {$a->courses} Kurs(e), davon {$a->missing} ohne Buchungsoption in dieser Buchungsinstanz. Ein Hintergrundprozess erstellt die fehlenden Buchungsoptionen mit den Namen der Kurse beim nächsten Cron-Lauf.';
$string['autocreateoption:syncnow:confirmnousers'] = 'Die in die Kurse eingeschriebenen Nutzer:innen werden nicht gebucht, weil "In den Kurs eingeschriebene Nutzer:innen in die erstellte Buchungsoption buchen" in den <a href="{$a}">Einstellungen der Buchungsinstanz</a> deaktiviert ist.';
$string['autocreateoption:syncnow:confirmusers'] = 'Die in diese Kurse eingeschriebenen Nutzer:innen werden in die Buchungsoptionen gebucht, auch in die bereits zuvor automatisch erstellten Buchungsoptionen.';
$string['autocreateoption:syncnow:nocategory'] = 'Mit dieser Buchungsinstanz ist kein Kursbereich verknüpft. Verknüpfen Sie zuerst einen in den Einstellungen der Buchungsinstanz.';
$string['autocreateoption:syncnow:queued'] = 'Die Synchronisation des verknüpften Kursbereichs wurde eingereiht und läuft beim nächsten Cron-Lauf.';
$string['autocreateoption:syncnow_desc'] = 'Erstellt die fehlenden Buchungsoptionen für die Kurse, die bereits im verknüpften Kursbereich liegen, und bucht, wenn oben aktiviert, die in diese Kurse eingeschriebenen Nutzer:innen. Es werden die gespeicherten Einstellungen verwendet, speichern Sie Ihre Änderungen also zuerst.';
$string['autocreateoptioncategoryid'] = 'Kursbereich: Für jeden neuen Kurs eine Buchungsoption erstellen';
$string['autocreateoptioncategoryid:disabled'] = 'Keine Buchungsoptionen automatisch erstellen';
$string['autocreateoptioncategoryid:owncategory'] = 'Der Kursbereich des Kurses, in dem sich diese Buchungsinstanz befindet, kann nicht verknüpft werden, da Buchungsoptionen dieser Instanz dort eigene Kurse anlegen können.';
$string['autocreateoptioncategoryid_help'] = 'Sobald ein Kurs direkt im gewählten Kursbereich angelegt wird, wird in dieser Buchungsinstanz eine Buchungsoption mit dem Namen des Kurses erstellt. Kurse in Unterbereichen werden nicht berücksichtigt. Die Buchungsoption wird kurz nach dem Anlegen des Kurses von einem Hintergrundprozess erstellt. Kurse, die beim Verknüpfen bereits im Kursbereich liegen, erhalten ihre Buchungsoptionen über "Verknüpften Kursbereich jetzt synchronisieren" (Button unten, auch in der Navigation der Buchungsinstanz).

Der Kursbereich des Kurses, in dem sich diese Buchungsinstanz befindet, wird nicht angeboten, da Buchungsoptionen dieser Instanz dort eigene verknüpfte Kurse anlegen können, was wiederum weitere Buchungsoptionen auslösen würde.';
$string['autocreateoptionlinkcourse'] = 'Neuen Kurs mit der erstellten Buchungsoption verknüpfen';
$string['autocreateoptionlinkcourse_help'] = 'Wenn aktiviert, wird die erstellte Buchungsoption mit dem neuen Kurs verknüpft, sodass Nutzer:innen, die die Option buchen, in den Kurs eingeschrieben werden. Wenn nicht aktiviert, wird die Buchungsoption ohne verknüpften Kurs erstellt.';
$string['autocreateoptionsynccompletion'] = 'Buchung abschließen, wenn der Kurs abgeschlossen wird';
$string['autocreateoptionsynccompletion_help'] = 'Schließt ein:e Nutzer:in einen Kurs des verknüpften Kursbereichs ab, wird die Buchung in der Buchungsoption dieses Kurses als abgeschlossen markiert - mit dem Abschlussdatum des Kurses. Das gilt für die Buchungsoption, die für den Kurs erstellt wurde (mit oder ohne verknüpften Kurs), und für jede andere Buchungsoption dieser Buchungsinstanz, die mit dem Kurs verknüpft ist. Eine bereits abgeschlossene Buchung wird nicht verändert. Nutzer:innen, die den Kurs schon vor ihrer Buchung abgeschlossen haben, erhalten den Abschluss durch die Synchronisation der Einschreibungen und durch "Verknüpften Kursbereich jetzt synchronisieren".';
$string['autocreateoptionsyncenrolments'] = 'In den Kurs eingeschriebene Nutzer:innen in die erstellte Buchungsoption buchen';
$string['autocreateoptionsyncenrolments_help'] = 'Nutzer:innen, die in einen Kurs der verknüpften Kategorie eingeschrieben sind, werden in die Buchungsoption gebucht, die für diesen Kurs erstellt wurde - egal über welche Einschreibemethode (manuell, Selbsteinschreibung, Kohortensynchronisation, Metalink, ...). Kurs-Bearbeiter:innen und Trainer:innen der Buchungsoption werden nicht gebucht. Die Buchungen ignorieren Limits, Bedingungen und Preise der Option und versenden keine Bestätigungsmail; die Buchungsregeln werden ausgeführt.

Sobald eine Nutzerin oder ein Nutzer keine Einschreibung im Kurs mehr hat, wird die Buchung wieder entfernt, ohne Stornierungsmail. Eine gesperrte Einschreibung behält die Buchung. Buchungen, die Nutzer:innen selbst vorgenommen haben, werden nie entfernt. Wer die Buchung storniert hat, wird erst nach einer neuen Einschreibung wieder gebucht.

Bei einem Selbstlernkurs (einer Option mit Dauer) endet der Zugang einer synchronisierten Nutzerin oder eines Nutzers nach Ablauf der Dauer, gerechnet ab der Buchung: Das Enddatum wird auf der bereits vorhandenen Einschreibung gesetzt. Das ist nur bei bearbeitbaren Einschreibemethoden möglich (manuell, Selbsteinschreibung). Wer über Kohortensynchronisation, Metalink oder eine andere synchronisierte Methode eingeschrieben wurde, behält den Zugang, den diese Methode gewährt.

Die Buchung erfolgt kurz nach der Einschreibung durch einen Hintergrund-Task. Wird diese Einstellung später aktiviert, werden auch die bereits eingeschriebenen Nutzer:innen der Kurse bestehender, automatisch erstellter Optionen gebucht.';
$string['autocreateoptiontemplateid'] = 'Vorlage für automatisch erstellte Buchungsoptionen';
$string['autocreateoptiontemplateid_help'] = 'Die Buchungsoptionsvorlage, die für Buchungsoptionen neuer Kurse verwendet wird. Der Name der Buchungsoption ist immer der vollständige Name des Kurses.';
$string['autoenrol'] = 'Nutzer:innen automatisch in verknüpften Kurs einschreiben';
$string['autoenrol_help'] = 'Falls ausgewählt werden Nutzer:innen automatisch in den Kurs eingeschrieben sobald sie die Buchung durchgeführt haben und wieder ausgetragen, wenn die Buchung storniert wird.';
$string['automaticbookingoptioncompletion'] = 'Buchungsoption abgeschlossen, wenn Kurs abgeschlossen ist';
$string['automaticbookingoptioncompletion_desc'] = 'Wenn aktiviert, wird die Buchungsoption als abgeschlossen gesetzt, sobald der zugehörige Kurs abgeschlossen ist.';
$string['automaticcoursecreation'] = 'Automatische Erstellung von Moodle-Kursen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['availability'] = 'Verfügbarkeit';
$string['availabilityconditions'] = 'Verfügbarkeit einschränken';
$string['availabilityconditionsdashboard'] = 'Booking: Verfügbarkeitsbedingungen - Skip & Freeze Dashboard';
$string['availabilityconditionsdashboard_desc'] = 'Verwalten Sie pro Verfügbarkeitsbedingung, ob sie Standard, nur eingefroren oder übersprungen und eingefroren ist. Bestehende Skip-Einstellungen bleiben aus Gründen der Rückwärtskompatibilität lesbar, bis das neue Dashboard gespeichert wurde.';
$string['availabilityconditionsenrollinkcolumn'] = 'Bei Einschreibelink überspringen';
$string['availabilityconditionsenrollinkcolumn_help'] = 'Wenn angehakt, wird diese Verfügbarkeitsbedingung umgangen, wenn eine Buchung über einen Einschreibelink erfolgt. Normale Buchungen sind nicht betroffen: Dort wird die Bedingung weiterhin gemäß ihrem Zustand in der Spalte "Skip/Freeze-Bedingung" geprüft, und ihre Formularfelder werden nicht gesperrt.';
$string['availabilityconditionsheader'] = '<i class="fa fa-fw fa-key" aria-hidden="true"></i>&nbsp;Verfügbarkeit einschränken';
$string['availabilityconditionslegacynotice'] = 'Legacy-Skip-Einstellungen sind auf dieser Seite noch aktiv. Beim Speichern des Dashboards wird die aktuelle Auswahl in das neue Zustandsmodell migriert.';
$string['availabilityconditionssettingscolumn'] = 'Spezifische Einstellungen';
$string['availabilityconditionssettingscolumn_help'] = 'Die Links in dieser Spalte öffnen den passenden Abschnitt auf der Hauptseite der Booking-Plugin-Einstellungen für Bedingungen mit zusätzlichen erweiterten Optionen. Bedingungen ohne eigene Einstellungen zeigen keinen Link.';
$string['availabilityconditionssettingslink'] = 'In Plugin-Einstellungen bearbeiten';
$string['availabilityconditionsstatecolumn'] = 'Skip/Freeze-Bedingung';
$string['availabilityconditionsstatecolumn_help'] = 'Wählen Sie aus, wie sich jede Verfügbarkeitsbedingung verhalten soll:<br><br>
<strong>Standard</strong>: Die Bedingung verhält sich normal. Sie wird während des Buchungsprozesses geprüft und kann von berechtigten Nutzer:innen im Optionsformular bearbeitet werden.<br><br>
<strong>Nur einfrieren</strong>: Die Bedingung wird weiterhin geprüft, aber ihre Formularfelder werden gesperrt (bzw. für Nutzer:innen ohne Berechtigung ausgeblendet). Das ist sinnvoll, wenn die Regel fest vorgegeben sein soll, aber weiterhin vollständig geprüft werden muss.<br><br>
<strong>Überspringen und einfrieren</strong>: Die Bedingung wird während des Buchungsprozesses nicht geprüft und ihre Formularfelder werden gesperrt (bzw. für Nutzer:innen ohne Berechtigung ausgeblendet). Das kann die Performance verbessern, jedoch schützt die übersprungene Regel dann nicht mehr.';
$string['availabilityconditionstatedefault'] = 'Standard';
$string['availabilityconditionstatefreeze'] = 'Nur einfrieren';
$string['availabilityconditionstateskipandfreeze'] = 'Überspringen und einfrieren';
$string['availabilityinfotextsheading'] = 'Beschreibungstexte für verfügbare Buchungs- und Wartelistenplätze <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['available'] = 'Plätze verfügbar';
$string['availableplaces'] = 'Verfügbare Plätze: {$a->available} von {$a->maxanswers}';
$string['availplacesfull'] = 'Voll';
$string['back'] = 'Zurück';
$string['backtoresponses'] = '&lt;&lt; Zurück zu den Buchungen';
$string['badge:booking10'] = '<span class="badge badge-pill rounded-pill mod-booking-badge-booking10"><i class="fa fa-rocket" aria-hidden="true"></i> Booking 10</span>';
$string['badge:exp'] = '<span class="badge bg-danger text-light"><i class="fa fa-flask" aria-hidden="true"></i> Experimentell</span>';
$string['badge:pro'] = '<span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['baid'] = 'ID der Buchungsantwort';
$string['banusernames'] = 'Nutzer:innennamen ausschließen';
$string['banusernames_help'] = 'Komma getrennte Liste von Usernamen, die nicht teilnehmen können. Um Usernamen mit bestimmten Endungen auszuschließen, kann man folgendes eingeben: gmail.com, yahoo.com';
$string['banusernameswarning'] = 'Ihr Benutzername ist gesperrt, daher können Sie nicht buchen.';
$string['before'] = 'Vor';
$string['beforebookedtext'] = 'Vor der Buchung';
$string['beforebookedtext_help'] = 'Nachricht, die vor der Buchung der Option angezeigt wird';
$string['beforecompletedtext'] = 'Nach der Buchung';
$string['beforecompletedtext_help'] = 'Text der vor dem Abschluss angezeigt wird';
$string['bigbluebuttonmeeting'] = 'BigBlueButton-Meeting';
$string['biggerthan'] = 'ist größer als (Zahl)';
$string['billboardtext'] = 'Text der statt der ursprünglichen Beschreibung angezeigt wird';
$string['blockabove'] = 'Blockiere über';
$string['blockalways'] = 'Blockiere unabhängig von Plätzen';
$string['blockbelow'] = 'Blockiere unter';
$string['blockinglabel'] = 'Nachricht beim Blockieren';
$string['blockinglabel_help'] = 'Geben Sie die Nachricht ein, die angezeigt werden soll, wenn Buchungen blockiert werden.
Wenn Sie die Nachricht lokalisieren wollen, verwenden Sie die
<a href="https://docs.moodle.org/403/de/Mehrsprachiger_Inhalt" target="_blank">Moodle-Sprachfilter</a>.';
$string['blockoperator'] = 'Operator';
$string['blockoperator_help'] = '<b>Blockiere über</b> ... Sobald der angegebene Prozentsatz an Buchungen erreicht ist, wird das Online-Buchen geblockt,
es kann dann nur noch an der Kassa oder durch einen Admin gebucht werden.<br>
<b>Blockiere unter</b> ... Das Buchen wird geblockt bis der angegebene Prozentsatz an Buchungen erreicht ist,
bis dahin kann nur an der Kassa oder durch einen Admin gebucht werden.';
$string['boactioncancelbookingdesc'] = "Wird verwendet, wenn eine Option mehrmals gekauft werden können soll.";
$string['boactioncancelbookingvalue'] = "Aktiviere sofortige Ausbuchung";
$string['boactionname'] = "Name der Aktion";
$string['boactiononcancel'] = "Beim Stornieren ausführen";
$string['boactiononcancel_desc'] = "Diese Aktion beim Stornieren einer Buchung ausführen statt beim Buchen.";
$string['boactions'] = 'Aktionen nach der Buchung <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span> <span class="badge bg-danger text-light"><i class="fa fa-flask" aria-hidden="true"></i> Experimentell</span>';
$string['boactions_desc'] = "Aktionen nach der Buchung sind derzeit ein experimentelles Feature.
Sie können es ausprobieren, aber bitte verwenden Sie es noch auf keiner Produktivplattform!";
$string['boactionselectuserprofilefield'] = "Wähle Profilfeld";
$string['boactionuserprofilefieldvalue'] = 'Wert';
$string['bocondallowedtobookforuser'] = 'allowedtobookforuser: Darf für die ausgewählte Person buchen';
$string['bocondallowedtobookforuserfullnotavailable'] = 'Keine Berechtigung, diese Option für {$a} zu buchen';
$string['bocondallowedtobookforusernotavailable'] = 'Sie dürfen nicht für {$a} buchen';
$string['bocondallowedtobookininstance'] = 'Buchen soll auch ohne spezielle Berechtigung möglich sein';
$string['bocondallowedtobookininstanceanyways'] = "Benutzer:innen dürfen auch ohne die Berechtigung '<b>mod/booking:choose</b>' buchen.<br>
<div class='text-danger'>Hinweis: Sowohl dieses als auch das darüberliegende Kästchen müssen angehakt sein, um dies zu aktivieren.</div>";
$string['bocondallowedtobookininstanceavailable'] = 'Buchen';
$string['bocondallowedtobookininstancefullavailable'] = 'Buchen möglich';
$string['bocondallowedtobookininstancefullnotavailable'] = 'Kein Recht auf dieser Instanz zu buchen';
$string['bocondallowedtobookininstancenotavailable'] = 'Buchen nicht möglich';
$string['bocondalreadybooked'] = 'alreadybooked: Von diesem User bereits gebucht';
$string['bocondalreadybookedavailable'] = 'Noch nicht gebucht';
$string['bocondalreadybookedfullavailable'] = 'Nutzer:in hat noch nicht gebucht';
$string['bocondalreadybookedfullnotavailable'] = 'Gebucht';
$string['bocondalreadybookednotavailable'] = 'Gebucht';
$string['bocondalreadyreserved'] = 'alreadyreserved: Von diesem User bereits in den Warenkorb gelegt';
$string['bocondalreadyreservedavailable'] = 'Noch nicht in den Warenkorb gelegt';
$string['bocondalreadyreservedfullavailable'] = 'Noch nicht in den Warenkorb gelegt';
$string['bocondalreadyreservedfullnotavailable'] = 'In den Warenkorb gelegt';
$string['bocondalreadyreservednotavailable'] = 'In den Warenkorb gelegt';
$string['bocondaskforconfirmation'] = 'askforconfirmation: Manuelle Bestätigung der Buchung';
$string['bocondaskforconfirmationavailable'] = 'Buchen';
$string['bocondaskforconfirmationfullavailable'] = 'Buchen möglich';
$string['bocondaskforconfirmationfullnotavailable'] = 'Buchen - auf Warteliste';
$string['bocondaskforconfirmationnotavailable'] = 'Buchen - auf Warteliste';
$string['bocondbookingclosingtimefullnotavailable'] = 'Konnte bis {$a} gebucht werden.';
$string['bocondbookingclosingtimenotavailable'] = 'Konnte bis {$a} gebucht werden.';
$string['bocondbookingopeningtimefullnotavailable'] = 'Kann ab {$a} gebucht werden.';
$string['bocondbookingopeningtimenotavailable'] = 'Kann ab {$a} gebucht werden.';
$string['bocondbookingpolicy'] = 'Buchungsbedingungen';
$string['bocondbookingtime'] = 'Nur in einer bestimmten Zeit buchbar';
$string['bocondbookingtimeavailable'] = 'Innerhalb der normalen Buchungszeiten.';
$string['bocondbookingtimenotavailable'] = 'Nicht innerhalb der normalen Buchungszeiten.';
$string['bocondbookitbutton'] = 'bookitbutton: Zeige den normalen Buchen-Button.';
$string['bocondbookondetail'] = 'bookondetail: Nur auf Detailseite buchen';
$string['bocondbookwithcredits'] = 'bookwithcredits: Mit Guthaben buchen';
$string['bocondbookwithsubscription'] = 'bookwithsubscription: Mit Abonnement buchen';
$string['bocondcampaignblockbooking'] = 'campaignblockbooking: Kampagne blockiert Buchung';
$string['bocondcancelmyself'] = 'cancelmyself: Selbst stornieren';
$string['bocondcancelmyselfbookedbybuyer'] = 'Diese Buchung wurde für Sie vorgenommen. Nur die Person, die gebucht hat, kann sie stornieren oder ihre Slots ändern.';
$string['bocondcancelmyselfenrollinkused'] = 'Sie können nicht mehr stornieren, da Ihr Einschreibelink bereits genutzt wurde.';
$string['bocondcapbookingchoose'] = 'capbookingchoose: Berechtigung zum Buchen';
$string['bocondcapbookingchooseavailable'] = 'Buchen möglich';
$string['bocondcapbookingchoosefullavailable'] = 'Berechtigung auf dieser Instanz zu buchen';
$string['bocondcapbookingchoosefullnotavailable'] = 'Kein Recht auf dieser Instanz zu buchen';
$string['bocondcapbookingchoosenotavailable'] = 'Buchen nicht möglich';
$string['bocondconfirmaskforconfirmation'] = 'confirmaskforconfirmation: Buchungsanfrage bestätigen';
$string['bocondconfirmation'] = 'confirmation: Buchungsbestätigung';
$string['bocondconfirmbookit'] = 'confirmbookit: Buchung bestätigen';
$string['bocondconfirmbookwithcredits'] = 'confirmbookwithcredits: Buchung mit Guthaben bestätigen';
$string['bocondconfirmbookwithsubscription'] = 'confirmbookwithsubscription: Buchung mit Abonnement bestätigen';
$string['bocondconfirmcancel'] = 'confirmcancel: Stornierung bestätigen';
$string['bocondcustomform'] = 'Formular ausfüllen';
$string['bocondcustomformavailable'] = 'Buchen';
$string['bocondcustomformdeleteinfoscheckboxuser'] = 'Checkbox um Angaben zu löschen';
$string['bocondcustomformdeleteinfoscheckboxusertext'] = 'Möchten Sie, dass Ihre hier gemachten Angaben nach Abschluss der Veranstaltung gelöscht werden?';
$string['bocondcustomformdeleteinfoscolumn'] = 'Angaben löschen';
$string['bocondcustomformfullavailable'] = 'Buchen ist möglich';
$string['bocondcustomformfullnotavailable'] = 'Buchen ist nicht möglich';
$string['bocondcustomformfullybooked'] = 'Die Option "{$a}" ist bereits voll gebucht.';
$string['bocondcustomformlabel'] = "Bezeichnung";
$string['bocondcustomformmail'] = "E-Mail";
$string['bocondcustomformmailerror'] = "Die E-Mail ist nicht richtig.";
$string['bocondcustomformnotavailable'] = 'Buchen';
$string['bocondcustomformnotempty'] = 'Darf nicht leer sein';
$string['bocondcustomformnumberserror'] = "Bitte trage eine gültige Zahl an Tagen ein.";
$string['bocondcustomformrestrict'] = 'Formular muss vor der Buchung ausgefüllt werden';
$string['bocondcustomformstillavailable'] = "noch verfügbar";
$string['bocondcustomformurl'] = "Url";
$string['bocondcustomformurlerror'] = "Die URL ist nicht valide oder beginnt nicht mit http oder https.";
$string['bocondcustomformvalue'] = 'Wert';
$string['bocondcustomformvalue_help'] = 'Was hier einzutragen ist, hängt vom Formulartyp ab:

* **Text anzeigen**: Der Text, der im Buchungsformular angezeigt wird.
* **Kurztext**, **Url**, **E-Mail**: Optional. Der Wert wird im Feld vorausgefüllt und kann beim Buchen überschrieben werden.
* **Dropdown-Menü**: Eine Auswahlmöglichkeit pro Zeile, siehe Infobox unter dem Feld.
* **Mehrere Nutzer:innen einschreiben**: Die voreingestellte Anzahl an Nutzer:innen. Sie kann beim Buchen geändert werden.
* **Formulartypen von Booking-Erweiterungen**: Siehe Beschreibung der jeweiligen Erweiterung.';
$string['bocondcustomuserprofilefieldavailable'] = 'Buchen';
$string['bocondcustomuserprofilefieldconnectsecondfield'] = 'Mit weiterem Profilfeld verbinden';
$string['bocondcustomuserprofilefieldfield'] = 'Profilfeld';
$string['bocondcustomuserprofilefieldfield2'] = 'Zweites Profilfeld';
$string['bocondcustomuserprofilefieldfullavailable'] = 'Buchen möglich';
$string['bocondcustomuserprofilefieldfullnotavailable'] = 'Nur Benutzer:innen, bei denen das benutzerdefinierte Profilfeld
 {$a->profilefield} auf den Wert {$a->value} gesetzt ist, dürfen buchen.<br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondcustomuserprofilefieldnotavailable'] = 'Buchen nicht möglich';
$string['bocondcustomuserprofilefieldoperator'] = 'Operator';
$string['bocondcustomuserprofilefieldoperator2'] = 'Operator (2. Feld)';
$string['bocondcustomuserprofilefieldvalue'] = 'Wert';
$string['bocondcustomuserprofilefieldvalue2'] = 'Wert (2. Feld)';
$string['bocondelectivebookitbutton'] = 'electivebookitbutton: Wahlfach-Buchen-Button';
$string['bocondelectivenotbookable'] = 'electivenotbookable: Wahlfach nicht buchbar';
$string['bocondenrolledincohorts'] = 'Benutzer:in ist in bestimmte(n) globale(n) Gruppe(n) eingeschrieben';
$string['bocondenrolledincohortsavailable'] = 'Buchen';
$string['bocondenrolledincohortsfullavailable'] = 'Buchen möglich';
$string['bocondenrolledincohortsfullnotavailable'] = 'Nur Benutzer:innen, die in mindestens eine der folgenden globalen Gruppen eingeschrieben sind, dürfen buchen: {$a}
    <br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondenrolledincohortsfullnotavailableand'] = 'Nur Benutzer:innen, die in alle folgenden globalen Gruppen eingeschrieben sind, dürfen buchen: {$a}
<br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondenrolledincohortsnotavailable'] = 'Buchen nicht möglich, da Sie in mindestens eine der folgenden globalen Gruppen nicht eingeschrieben sind: {$a}';
$string['bocondenrolledincohortsnotavailableand'] = 'Buchen nicht möglich, da Sie nicht in alle der folgenden globalen Gruppen eingeschrieben sind: {$a}';
$string['bocondenrolledincohortswarning'] = 'Sie haben eine sehr hohe Anzahl an Globalen Gruppen auf Ihrem System. Nicht alle werden als Auswahl angezeigt. Wenn das ein Problem für Sie ist, kontaktieren Sie <a mailto="info@wunderyte.at">Wunderbyte</a>';
$string['bocondenrolledincourse'] = 'Benutzer:in ist in bestimmte(n) Kurs(e) eingeschrieben';
$string['bocondenrolledincourseavailable'] = 'Buchen';
$string['bocondenrolledincoursefullavailable'] = 'Buchen möglich';
$string['bocondenrolledincoursefullnotavailable'] = 'Nur Benutzer:innen, die in mindestens einen der folgenden Kurs(e) eingeschrieben sind, dürfen buchen: {$a}
    <br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondenrolledincoursefullnotavailableand'] = 'Nur Benutzer:innen, die in alle folgenden Kurs(e) eingeschrieben sind, dürfen buchen: {$a}
<br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondenrolledincoursefullnotcompleted'] = 'Nur Benutzer:innen, die zumindest einen der folgenden Kurse abgeschlossen haben, dürfen buchen: {$a}';
$string['bocondenrolledincoursefullnotcompletedand'] = 'Nur Benutzer:innen, die alle der folgenden Kurse abgeschlossen haben, dürfen buchen: {$a}';
$string['bocondenrolledincoursenotavailable'] = 'Buchen nicht möglich, da Sie in mindestens einen der folgenden Kurse nicht eingeschrieben sind: {$a}';
$string['bocondenrolledincoursenotavailableand'] = 'Buchen nicht möglich, da Sie nicht in alle der folgenden Kurse eingeschrieben sind: {$a}';
$string['bocondenrolledincoursenotcompleted'] = 'Buchen nicht erlaubt, weil Sie zumindest einen der folgenden Kurse noch nicht abgeschlossen haben: {$a}';
$string['bocondenrolledincoursenotcompletedand'] = 'Buchen nicht erlaubt, weil Sie nicht alle der folgenden Kurse abgeschlossen haben: {$a}';
$string['bocondenrolledincourserequirecompletion'] = 'Abschluss der ausgewählten Kurse erforderlich';
$string['bocondenrolledincourserequirecompletion_help'] = 'Der Kurs zählt erst, wenn die Person ihn abgeschlossen hat (Kursabschluss). Ein früher erreichter Abschluss zählt auch dann, wenn die Person nicht mehr eingeschrieben ist. Der SQL-Filter lässt sich mit dieser Einstellung nicht kombinieren.';
$string['bocondextensionrestriction'] = 'extensionrestriction: Eine Booking-Erweiterung erlaubt das Buchen nicht';
$string['bocondfullybooked'] = 'Ausgebucht';
$string['bocondfullybookedavailable'] = 'Buchen';
$string['bocondfullybookedfullavailable'] = 'Buchen möglich';
$string['bocondfullybookedfullnotavailable'] = 'Ausgebucht';
$string['bocondfullybookednomoredates'] = 'Keine Termine mehr verfügbar';
$string['bocondfullybookednotavailable'] = 'Ausgebucht';
$string['bocondfullybookedoverride'] = 'fullybookedoverride: Kann überbucht werden.';
$string['bocondfullybookedoverrideavailable'] = 'Buchen';
$string['bocondfullybookedoverridefullavailable'] = 'Buchen möglich';
$string['bocondfullybookedoverridefullnotavailable'] = 'Ausgebucht';
$string['bocondfullybookedoverridenotavailable'] = 'Ausgebucht';
$string['bocondhascompetency'] = 'Benutzer:in hat bestimmte Kompetenzen';
$string['bocondhascompetencyavailable'] = 'Buchen';
$string['bocondhascompetencyfullavailable'] = 'Buchen möglich';
$string['bocondhascompetencyfullnotavailable'] = 'Nur Benutzer:innen, die mind. eine der folgenden Kompetenzen haben, dürfen buchen: {$a}
    <br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondhascompetencyfullnotavailableand'] = 'Nur Benutzer:innen, die alle folgenden Kompetenzen haben, dürfen buchen: {$a}
<br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondhascompetencynotavailable'] = 'Buchen nicht möglich, da Sie mindestens eine der folgenden Kompetenzen nicht haben: {$a}';
$string['bocondhascompetencynotavailableand'] = 'Buchen nicht möglich, da Sie nicht alle folgenden Kompetenzen haben: {$a}';
$string['bocondinstanceavailability'] = 'instanceavailability: Voraussetzungen der Instanz';
$string['bocondinstanceavailabilityavailable'] = 'Buchen';
$string['bocondinstanceavailabilityfullavailable'] = 'Buchen möglich';
$string['bocondinstanceavailabilityfullnotavailable'] = '<a href="{$a}" target="_blank">Voraussetzungen der Buchungsinstanz</a> nicht erfüllt.<br>
Sie haben aber das Recht dennoch zu buchen.';
$string['bocondinstanceavailabilitynotavailable'] = 'Buchen nicht möglich';
$string['bocondisbookable'] = 'isbookable: Buchen ist erlaubt';
$string['bocondisbookableavailable'] = 'Buchen';
$string['bocondisbookablefullavailable'] = 'Buchen möglich';
$string['bocondisbookablefullnotavailable'] = 'Buchen ist nicht erlaubt.
 <br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondisbookableinstance'] = 'isbookableinstance: Buchungsinstanz ist buchbar';
$string['bocondisbookablenotavailable'] = 'Buchen nicht möglich';
$string['bocondiscancelled'] = 'iscancelled: Buchungsoption storniert';
$string['bocondiscancelledavailable'] = 'Buchen';
$string['bocondiscancelledfullavailable'] = 'Buchen möglich';
$string['bocondiscancelledfullnotavailable'] = 'Storniert';
$string['bocondiscancellednotavailable'] = 'Storniert';
$string['bocondisloggedin'] = 'isloggedin: User ist eingeloggt';
$string['bocondisloggedinavailable'] = 'Jetzt buchen';
$string['bocondisloggedinfullavailable'] = 'Buchung ist möglich';
$string['bocondisloggedinfullnotavailable'] = 'Benutzer:in ist nicht eingeloggt.';
$string['bocondisloggedinnotavailable'] = 'Log-In um zu buchen';
$string['bocondisloggedinprice'] = 'isloggedinprice: Zeige alle Preise wenn nicht eingelogged.';
$string['bocondmaxnumberofbookings'] = 'max_number_of_bookings: Maximum an Nutzer:innen erreicht, die dieser User buchen darf';
$string['bocondmaxnumberofbookingsavailable'] = 'Buchen';
$string['bocondmaxnumberofbookingsfullavailable'] = 'Buchen möglich';
$string['bocondmaxnumberofbookingsfullnotavailable'] = 'Nutzer:in hat die max. Buchungsanzahl erreicht';
$string['bocondmaxnumberofbookingsnotavailable'] = 'Max. Buchungsanzahl erreicht';
$string['bocondmaxoptionsfromcategory'] = 'maxoptionsfromcategory: Maximale Optionen aus Kategorie erreicht';
$string['bocondnooverlapping'] = 'Keine Überschneidungen mit anderen Buchungsoptionen erlaubt';
$string['bocondnooverlappingproxy'] = 'nooverlappingproxy: Überschneidungsprüfung (Proxy)';
$string['bocondnoshoppingcart'] = 'noshoppingcart: Kein Warenkorb verfügbar';
$string['bocondnotifymelist'] = 'Benachrichtigungsliste';
$string['bocondonnotifylistavailable'] = 'Buchen';
$string['bocondonnotifylistfullavailable'] = 'Buchen möglich';
$string['bocondonnotifylistfullnotavailable'] = 'Ausgebucht - Nutzer:in ist auf der Benachrichtigungliste';
$string['bocondonnotifylistnotavailable'] = 'Ausgebucht - Sie sind auf der Benachrichtigungsliste';
$string['bocondonwaitinglist'] = 'onwaitinglist: Auf Warteliste';
$string['bocondonwaitinglistavailable'] = 'Buchen';
$string['bocondonwaitinglistfullavailable'] = 'Buchen möglich';
$string['bocondonwaitinglistfullnotavailable'] = 'Nutzer:in ist auf der Warteliste';
$string['bocondonwaitinglistnotavailable'] = 'Sie sind auf der Warteliste';
$string['bocondonwaitinglistwaitforconfirmation'] = 'Warten auf Bestätigung';
$string['bocondoptionhasstarted'] = 'Hat bereits begonnen';
$string['bocondoptionhasstartedavailable'] = 'Buchen';
$string['bocondoptionhasstartedfullavailable'] = 'Buchen möglich';
$string['bocondoptionhasstartedfullnotavailable'] = 'Bereits begonnen - User können nicht mehr buchen';
$string['bocondoptionhasstartednotavailable'] = 'Bereits begonnen - Buchen nicht mehr möglich';
$string['bocondotheroptionsavailable'] = 'Verknüpfte Buchungsoptionen nicht verfügbar';
$string['bocondpreviouslybooked'] = 'Benutzer:in hat früher eine bestimmte Option gebucht';
$string['bocondpreviouslybookedavailable'] = 'Buchen';
$string['bocondpreviouslybookedbookednotcompleted'] = 'Die Option <a href="{$a->url}">{$a->title}</a> ist gebucht, aber nicht abgeschlossen; nur Benutzer:innen, die sie abgeschlossen haben, dürfen buchen.';
$string['bocondpreviouslybookedbookednotcompletedfull'] = 'Die Option <a href="{$a->url}">{$a->title}</a> ist gebucht, aber nicht abgeschlossen; nur Benutzer:innen, die sie abgeschlossen haben, dürfen buchen.
 <br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondpreviouslybookedcompletedfullnotavailable'] = 'Nur Benutzer:innen, die <a href="{$a->url}">{$a->title}</a> bereits abgeschlossen haben, dürfen buchen.
 <br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondpreviouslybookedcompletedfullnotavailableall'] = 'Nur Benutzer:innen, die alle folgenden Optionen bereits abgeschlossen haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookedcompletedfullnotavailableany'] = 'Nur Benutzer:innen, die zumindest eine der folgenden Optionen bereits abgeschlossen haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookedcompletednotavailable'] = 'Nur Benutzer:innen, die <a href="{$a->url}">{$a->title}</a> bereits abgeschlossen haben, dürfen buchen.';
$string['bocondpreviouslybookedcompletednotavailableall'] = 'Nur Benutzer:innen, die alle folgenden Optionen bereits abgeschlossen haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookedcompletednotavailableany'] = 'Nur Benutzer:innen, die zumindest eine der folgenden Optionen bereits abgeschlossen haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookeddeletedoption'] = 'Gelöschte Buchungsoption (ID {$a})';
$string['bocondpreviouslybookedfullavailable'] = 'Buchen möglich';
$string['bocondpreviouslybookedfullnotavailable'] = 'Nur Benutzer:innen, die früher bereits <a href="{$a->url}">{$a->title}</a> gebucht haben, dürfen buchen.
 <br>Sie haben aber das Recht dennoch zu buchen.';
$string['bocondpreviouslybookedfullnotavailableall'] = 'Nur Benutzer:innen, die früher bereits alle folgenden Optionen gebucht haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookedfullnotavailableany'] = 'Nur Benutzer:innen, die früher bereits zumindest eine der folgenden Optionen gebucht haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookednooption'] = 'In der Verfügbarkeitsbedingung „früher gebucht“ ist keine Buchungsoption ausgewählt.';
$string['bocondpreviouslybookednotavailable'] = 'Nur Benutzer:innen, die früher bereits <a href="{$a->url}">{$a->title}</a> gebucht haben, dürfen buchen.';
$string['bocondpreviouslybookednotavailableall'] = 'Nur Benutzer:innen, die früher bereits alle folgenden Optionen gebucht haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookednotavailableany'] = 'Nur Benutzer:innen, die früher bereits zumindest eine der folgenden Optionen gebucht haben, dürfen buchen: {$a}';
$string['bocondpreviouslybookedoperator'] = 'Welche der ausgewählten Buchungsoptionen gebucht sein müssen';
$string['bocondpreviouslybookedoptionid'] = 'Buchungsoption';
$string['bocondpreviouslybookedrequirecompletion'] = 'Abschluss der ausgewählten Buchungsoption erforderlich';
$string['bocondpreviouslybookedrestrict'] = 'User hat früher bereits eine bestimmte Option gebucht';
$string['bocondpriceisset'] = 'priceisset: Preis ist vorhanden';
$string['bocondpriceissetavailable'] = 'Buchen';
$string['bocondpriceissetfullavailable'] = 'Buchen möglich';
$string['bocondpriceissetfullnotavailable'] = 'Preis gesetzt, Bezahlung nötig';
$string['bocondpriceissetnotavailable'] = 'Muss bezahlt werden';
$string['bocondselectusers'] = 'Nur bestimmte Benutzer:in(nen) dürfen buchen';
$string['bocondselectusersavailable'] = 'Buchen';
$string['bocondselectusersfullavailable'] = 'Buchen möglich';
$string['bocondselectusersfullnotavailable'] = 'Nur die folgenden Nutzer:innen können buchen:<br>{$a}';
$string['bocondselectusersnotavailable'] = 'Buchen nicht möglich';
$string['bocondselectusersremoveafterbooking'] = 'Benutzer:innen nach der Buchung aus der Liste entfernen';
$string['bocondselectusersremoveafterbooking_help'] = 'Sobald eine der ausgewählten Personen bucht, wird sie aus der Liste entfernt. Die Buchung bleibt bestehen. Eine Buchung auf die Warteliste entfernt die Person nicht. Ist die Liste leer, kann niemand diese Buchungsoption buchen, bis wieder Personen ausgewählt werden.';
$string['bocondselectusersrestrict'] = 'Nur bestimmte Benutzer:in(nen) dürfen buchen';
$string['bocondselectusersuserids'] = 'Benutzer:in(nen), die buchen dürfen';
$string['bocondselectusersuserids_help'] = '<p>Wenn Sie diese Einschränkung verwenden, können nur ausgewählten Personen diese Veranstaltung buchen.</p>
<p>Sie können diese Einschränkung aber auch verwenden, um es bestimmten Personen zu ermöglichen, andere Einschränkungen zu umgehen:</p>
<p>(1) Klicken Sie hierzu auf das Häkchen "Steht in Bezug zu einer anderen Einschränkung"<br>
(2) Stellen Sie sicher, dass der Operator "ODER" ausgewählt ist<br>
(3) Wählen Sie alle Einschränkungen aus, die umgangen werden sollen.</p>
<p>Beispiele:<br>
"Ausgebucht" => Die ausgewählte Person darf auch dann buchen, wenn die Veranstaltung bereits ausgebucht ist.<br>
"Nur in einer bestimmten Zeit buchbar" => Die ausgewählte Person darf auch außerhalb der normalen Buchungszeiten buchen</p>';
$string['bocondslotbooking'] = 'Slot auswählen';
$string['bocondslotmove'] = 'Gebuchten Slot umbuchen';
$string['bocondsubbooking'] = 'Zusatzbuchungen sind vorhanden';
$string['bocondsubbookingavailable'] = 'Buchen';
$string['bocondsubbookingblocks'] = 'Zusatzbuchung blockiert Verfügbarkeit';
$string['bocondsubbookingblocksavailable'] = 'Buchen';
$string['bocondsubbookingblocksfullavailable'] = 'Buchen möglich';
$string['bocondsubbookingblocksfullnotavailable'] = 'Buchen möglich';
$string['bocondsubbookingblocksnotavailable'] = 'Buchen';
$string['bocondsubbookingfullavailable'] = 'Buchen möglich';
$string['bocondsubbookingfullnotavailable'] = 'Buchen möglich';
$string['bocondsubbookingnotavailable'] = 'Buchen';
$string['bocondsubisbookableavailable'] = 'Buchen';
$string['bocondsubisbookablefullavailable'] = 'Buchen möglich';
$string['bocondsubisbookablefullnotavailable'] = 'Sie müssen zuerst buchen bevor sie Zusatzbuchungen vornehmen können.';
$string['bocondsubisbookablenotavailable'] = 'Sie müssen zuerst buchen bevor sie Zusatzbuchungen vornehmen können.';
$string['boconduserprofilefield1default'] = 'User-Profilfeld hat einen bestimmten Wert';
$string['boconduserprofilefield1defaultrestrict'] = 'Ein ausgewähltes Userprofilfeld soll einen bestimmten Wert haben';
$string['boconduserprofilefield2custom'] = 'Benutzerdefiniertes User-Profilfeld hat einen bestimmten Wert';
$string['boconduserprofilefield2customrestrict'] = 'Ein ausgewähltes benutzerdefiniertes Userprofilfeld soll einen bestimmten Wert haben';
$string['boconduserprofilefieldavailable'] = 'Buchen';
$string['boconduserprofilefieldfield'] = 'Profilfeld';
$string['boconduserprofilefieldfullavailable'] = 'Buchen möglich';
$string['boconduserprofilefieldfullnotavailable'] = 'Nur Benutzer:innen, bei denen das Profilfeld
 {$a->profilefield} auf den Wert {$a->value} gesetzt ist, dürfen buchen.<br>Sie haben aber das Recht dennoch zu buchen.';
$string['boconduserprofilefieldnotavailable'] = 'Buchen nicht möglich';
$string['boconduserprofilefieldoperator'] = 'Operator';
$string['boconduserprofilefieldvalue'] = 'Wert';
$string['bocustomheaders'] = "Zusätzliche HTTP-Header";
$string['bocustomheaders_desc'] = "Optional. Ein \"Header-Name: Wert\" pro Zeile, z. B. \"Authorization: Bearer abc123\". Wird zusätzlich zum Standard-Header gesendet.";
$string['bojsonbody'] = "JSON-Body";
$string['bojsonbody_desc'] = "Optional. Wenn gesetzt, wird die Anfrage als JSON statt als Formularfelder gesendet. Platzhalter: {email}, {firstname}, {lastname}, {username}, {userid}, {optionid} sowie jedes Custom-Form-Feld {key}.";
$string['bojwtalg'] = "JWT-Signaturalgorithmus";
$string['bojwtalg_desc'] = "HS256 signiert mit einem gemeinsamen Geheimnis (das Geheimnis ins Signierschlüssel-Feld eintragen). RS256 signiert mit einem privaten RSA-Schlüssel (den PEM-Privatschlüssel ins Signierschlüssel-Feld eintragen); der Empfänger prüft mit dem passenden öffentlichen Schlüssel, es muss also kein Geheimnis geteilt werden.";
$string['bojwtaudience'] = "JWT-Empfänger (aud)";
$string['bojwtaudience_desc'] = "Optional. Kennung des vorgesehenen Empfängers, als Standard-Claim \"aud\" gesetzt, damit der Empfänger für jemand anderen bestimmte Tokens ablehnen kann.";
$string['bojwtenable'] = "Anfrage mit einem JWT signieren";
$string['bojwtenable_desc'] = "Optional. Fügt ein signiertes JSON Web Token (RFC 7519) hinzu, das belegt, dass die Anfrage von dieser Website stammt und nicht verändert wurde. Jeder JWT-fähige Empfänger kann es prüfen. Empfohlen zusammen mit einem JSON-Body (das Token bindet den exakten Body über einen body_sha256-Claim).";
$string['bojwtheader'] = "JWT-Header-Name";
$string['bojwtheader_desc'] = "Optional, Standard \"Authorization\" (gesendet als \"Bearer <Token>\"). Anderen Header-Namen setzen, wenn der Empfänger das rohe Token woanders erwartet (z. B. \"X-Webhook-Token\").";
$string['bojwtkey'] = "JWT-Signierschlüssel";
$string['bojwtkey_desc'] = "Das gemeinsame HS256-Geheimnis oder der private RS256-PEM-Schlüssel zum Signieren des Tokens. Wird bei der Aktion gespeichert und nie an den Empfänger gesendet.";
$string['bojwtkid'] = "JWT-Schlüssel-ID (kid)";
$string['bojwtkid_desc'] = "Optional. Bei RS256 die Schlüssel-ID im Token-Header, damit ein Empfänger mit mehreren öffentlichen Schlüsseln (ein JWKS) den richtigen auswählen kann.";
$string['bojwtttl'] = "JWT-Gültigkeitsdauer (Sekunden)";
$string['bojwtttl_desc'] = "Optional, Standard 300. Wie lange das Token gültig bleibt (der \"exp\"-Claim). Kurz halten, um Replay zu begrenzen.";
$string['bonumberofdays'] = "Anzahl der tage";
$string['bookagain'] = 'Erneut buchen';
$string['bookagainwithcountplural'] = 'Erneut buchen (bereits {$a} Mal gebucht)';
$string['bookagainwithcountsingular'] = 'Erneut buchen (bereits 1 Mal gebucht)';
$string['bookallstudents'] = 'Alle Teilnehmer:innen buchen';
$string['bookallstudentsqueued'] = 'Die Sammelbuchung wurde als Aufgabe eingereiht. Dies kann ein bis zwei Minuten dauern.';
$string['bookallstudentsresult'] = 'Sammelbuchung abgeschlossen. Gebucht: {$a->booked}, Warteliste: {$a->waitinglist}, übersprungen: {$a->skipped}, fehlgeschlagen: {$a->failed}.';
$string['bookallstudentsstoppedforcapacity'] = 'Gestoppt, da keine weiteren Plätze/Slots verfügbar waren.';
$string['bookanyoneswitchoff'] = '<i class="fa fa-user-times" aria-hidden="true"></i> Buchen von Nutzer:innen, die nicht eingeschrieben sind, nicht erlauben (empfohlen)';
$string['bookanyoneswitchon'] = '<i class="fa fa-user-plus" aria-hidden="true"></i> Buchen von Nutzer:innen, die nicht eingeschrieben sind, erlauben';
$string['bookanyonewarning'] = 'Achtung: Sie können nun beliebige Nutzer:innen buchen. Verwenden Sie diese Einstellung nur, wenn Sie genau wissen, was Sie tun.
 Das Buchen von Nutzer:innen, die nicht in den Kurs eingeschrieben sind, kann möglicherweise zu Problemen führen.';
$string['booked'] = 'Gebucht';
$string['bookedcount'] = 'Gebuchte Plätze';
$string['bookeddeleted'] = 'Buchung gelöscht';
$string['bookedpast'] = 'Gebucht (Kurs wurde bereits beendet)';
$string['bookedplaces'] = 'Anzahl an gebuchten Plätzen der Buchungsoption';
$string['bookedpreviously'] = ' | Bereits gebucht';
$string['bookedpreviouslyxtimes'] = ' | Bereits {$a} Mal gebucht';
$string['bookedslotsfromevent'] = 'Slots aus dem auslosenden Ereignis (unterstützt Slot gebucht/verschoben/storniert).';
$string['bookedteachersshowemails'] = 'E-Mail-Adressen von Trainer:innen, bei denen gebucht wurde, anzeigen';
$string['bookedteachersshowemails_desc'] = 'Wenn Sie diese Einstellung aktivieren, dann werden bereits gebuchten Benutzer:innen
die E-Mail-Adressen ihrer Trainer:innen angezeigt.';
$string['bookedtext'] = 'Buchungsbestätigung';
$string['bookedtextmessage'] = 'Ihre Buchung wurde registriert:
{$a->bookingdetails}
<p>##########################################</p>
Buchungsstatus: {$a->status}
Teilnehmer:   {$a->participant}
Zur Buchungsübersicht: {$a->bookinglink}
Hier geht\'s zum dazugehörigen Kurs: {$a->courselink}
';
$string['bookedtextsubject'] = 'Buchungsbestätigung für {$a->title}';
$string['bookedtextsubjectbookingmanager'] = 'Neue Buchung für {$a->title} von {$a->participant}';
$string['bookedusers'] = 'Gebuchte Nutzer:innen';
$string['bookelectivesbtn'] = 'Ausgewählte Wahlfächer buchen';
$string['booking'] = 'Buchung';
$string['booking:addinstance'] = 'Neue Buchungsinstanzen anlegen';
$string['booking:addoption'] = 'Neue Buchungsoptionen anlegen';
$string['booking:alwayscanapprove'] = 'Kann Buchungsantworten immer bestätigen/ablehnen';
$string['booking:assigndeputies'] = 'Stellvertretung erstellen';
$string['booking:bookallstudents'] = 'Alle eingeschriebenen Teilnehmer:innen in eine Option buchen';
$string['booking:bookanyone'] = 'Darf alle Nutzer:innen buchen';
$string['booking:bookforothers'] = "Für andere buchen";
$string['booking:bookmyteam'] = 'Mein Team buchen';
$string['booking:calculateprices'] = "Darf Preise neu berechnen";
$string['booking:cancelownoption'] = 'Eigene Buchungsoptionen stornieren (eigene Buchungsoptionen sind solche,
die man entweder selbst angelegt hat oder bei denen man als Trainer:in zugewiesen ist)';
$string['booking:canoverbook'] = "Darf überbuchen";
$string['booking:canreviewsubstitutions'] = "Kann Vertretungen als kontrolliert markieren";
$string['booking:canseeinvisibleoptions'] = 'Unsichtbare Buchungsoptionen sehen.';
$string['booking:canseenumberofbookings'] = 'Kann die tatsächliche Anzahl der Buchungen sehen (anstatt der Verfügbarkeitstexte)';
$string['booking:cansendmessages'] = 'Kann Nachrichten schicken.';
$string['booking:changecustomformofotherusers'] = 'Formularwerte (Customform), die andere Nutzer:innen beim Buchen eingegeben haben, bearbeiten (PRO)';
$string['booking:changelockedcustomfields'] = 'Kann gesperrte benutzerdefinierte Buchungsoptionsfelder verändern.';
$string['booking:choose'] = 'Buchen';
$string['booking:comment'] = 'Kommentare hinzufügen';
$string['booking:communicate'] = 'Kann kommunizieren (z.B. Nachrichten an gebuchte Nutzer:innen schicken)';
$string['booking:conditionforms'] = "Formulare von Buchungsbedingungen abschicken (z.B. Buchungsbedingungen oder Zusatzbuchungen)";
$string['booking:createcalendarsiteevents'] = 'Website-Termine für Buchungsoptionen im Kalender anlegen (für alle Nutzer:innen der Website sichtbar, keine Einschreibung nötig)';
$string['booking:deleteresponses'] = 'Buchungen löschen';
$string['booking:documentation'] = 'Booking: Dokumentation';
$string['booking:downloadchecklist'] = 'Checkliste herunterladen.';
$string['booking:downloadresponses'] = 'Buchungen herunterladen';
$string['booking:duplicateanycourse'] = 'Beliebigen Kurs als Duplizierungsvorlage auswählen (auch Kurse, auf die der/die Nutzer:in keinen Zugriff hat)';
$string['booking:duplicateownoption'] = 'Eigene Buchungsoptionen duplizieren (eigene Buchungsoptionen sind solche,
die man entweder selbst angelegt hat oder bei denen man als Trainer:in zugewiesen ist)';
$string['booking:editbookingrules'] = "Regeln bearbeiten (Pro)";
$string['booking:editcertificateconditions'] = 'Zertifikatsbedingungen bearbeiten';
$string['booking:editoptionformconfig'] = 'Buchungsoptionsfelder bearbeiten';
$string['booking:editownoption'] = 'Eigene Buchungsoptionen bearbeiten (eigene Buchungsoptionen sind solche,
die man entweder selbst angelegt hat oder bei denen man als Trainer:in zugewiesen ist)';
$string['booking:editperformance'] = 'Performance testen';
$string['booking:editscheduledmails'] = 'Geplante Mails bearbeiten';
$string['booking:editsemesters'] = 'Semester bearbeiten';
$string['booking:editteacherdescription'] = 'Beschreibung der Lehrenden bearbeiten';
$string['booking:editteachersownoption'] = 'Trainer:innen eigener Buchungsoptionen ändern, z. B. Vertretungen (eigene Buchungsoptionen sind solche,
die man entweder selbst angelegt hat oder bei denen man als Trainer:in zugewiesen ist)';
$string['booking:executebulkoperations'] = "Darf Bulk-Operationen durchführen";
$string['booking:expertoptionform'] = "Expert Buchungsoptions Formular";
$string['booking:importoptions'] = "Optionen importieren";
$string['booking:limitededitownoption'] = 'Weniger als editownoption, nur sehr beschränktes Editieren eigener Optionen erlaubt.';
$string['booking:managebookedusers'] = 'Buchungen von Nutzer:innen verwalten';
$string['booking:managebookingactions'] = 'Buchungsaktionen von Buchungsoptionen sehen und ändern';
$string['booking:managebookingsownoption'] = 'Buchungen eigener Buchungsoptionen verwalten (eigene Buchungsoptionen sind solche,
die man entweder selbst angelegt hat oder bei denen man als Trainer:in zugewiesen ist)';
$string['booking:managebulkcheck'] = 'Von der Massenversand-Prüfung zurückgestellte Regel-Mails verwalten';
$string['booking:managecomments'] = 'Kommentare verwalten';
$string['booking:managecustomfieldoptions'] = 'Wertelisten für benutzerdefinierte Buchungsfelder verwalten';
$string['booking:managecustomfields'] = 'Buchungsoptionsfelder verwalten';
$string['booking:manageoptiondates'] = 'Bearbeite Termine';
$string['booking:manageoptiontemplates'] = "Buchungsoptionsvorlagen verwalten";
$string['booking:managepricecategories'] = 'Preiskategorien verwalten';
$string['booking:manageslotunavailability'] = 'Abwesenheiten für Slot-Lehrende verwalten';
$string['booking:moveslots'] = 'Gebuchte Slots verschieben';
$string['booking:moveslotsself'] = 'Eigene gebuchte Slots umbuchen';
$string['booking:overrideboconditions'] = 'Nutzer:in darf buchen auch wenn Verfügbarkeit false zurückliefert.';
$string['booking:rate'] = 'Gewählte Buchungsoptionen bewerten';
$string['booking:readallinstitutionusers'] = 'Alle Benutzer:innen anzeigen';
$string['booking:readresponses'] = 'Buchungen ansehen';
$string['booking:reducedoptionform1'] = "1. Reduziertes Buchungsoptionsformular für Kursbereich.";
$string['booking:reducedoptionform2'] = "2. Reduziertes Buchungsoptionsformular für Kursbereich.";
$string['booking:reducedoptionform3'] = "3. Reduziertes Buchungsoptionsformular für Kursbereich.";
$string['booking:reducedoptionform4'] = "4. Reduziertes Buchungsoptionsformular für Kursbereich.";
$string['booking:reducedoptionform5'] = "5. Reduziertes Buchungsoptionsformular für Kursbereich.";
$string['booking:scanticket'] = 'Eintrittstickets scannen und prüfen (Teilnehmer:innen einlassen)';
$string['booking:seealllisttoapprove'] = 'Alle „listtoapprove“-Einträge anzeigen';
$string['booking:seepersonalteacherinformation'] = 'Detailinfos über Lehrende anzeigen';
$string['booking:semesters'] = 'Booking: Semester';
$string['booking:sendmailownoption'] = 'E-Mails an die gebuchten Nutzer:innen eigener Buchungsoptionen senden (eigene Buchungsoptionen sind solche,
die man entweder selbst angelegt hat oder bei denen man als Trainer:in zugewiesen ist)';
$string['booking:sendpollurl'] = 'Umfragelink senden';
$string['booking:sendpollurltoteachers'] = 'Umfragelink and Trainer:innen senden';
$string['booking:skill_mod_booking_add_price_category'] = 'KI-Skill: Preiskategorie anlegen';
$string['booking:skill_mod_booking_analyze_rules'] = 'KI-Skill: Buchungsregeln analysieren';
$string['booking:skill_mod_booking_book_users'] = 'KI-Skill: Nutzer:innen in eine Option einbuchen';
$string['booking:skill_mod_booking_bulk_update_options'] = 'KI-Skill: Buchungsoptionen sammelbearbeiten';
$string['booking:skill_mod_booking_configure_booking_instance'] = 'KI-Skill: Buchungsinstanz konfigurieren';
$string['booking:skill_mod_booking_create_option'] = 'KI-Skill: Buchungsoption erstellen';
$string['booking:skill_mod_booking_create_option_field'] = 'KI-Skill: Buchungsoptionsfeld anlegen';
$string['booking:skill_mod_booking_create_rule_from_template'] = 'KI-Skill: Buchungsregel aus Vorlage erstellen';
$string['booking:skill_mod_booking_create_selflearning_option'] = 'KI-Skill: Selbstlern-Option erstellen';
$string['booking:skill_mod_booking_create_slotbooking_option'] = 'KI-Skill: Slot-Buchungsoption erstellen';
$string['booking:skill_mod_booking_diagnose_booking_issue'] = 'KI-Skill: Buchungsproblem diagnostizieren';
$string['booking:skill_mod_booking_diagnose_cancellation_issue'] = 'KI-Skill: Stornierungsproblem diagnostizieren';
$string['booking:skill_mod_booking_diagnose_user_booking'] = 'KI-Skill: Buchung eines Nutzers diagnostizieren';
$string['booking:skill_mod_booking_diagnose_waitinglist'] = 'KI-Skill: Warteliste einer Buchungsoption diagnostizieren';
$string['booking:skill_mod_booking_get_option_details'] = 'KI-Skill: Details einer Buchungsoption abrufen';
$string['booking:skill_mod_booking_list_instance_settings'] = 'KI-Skill: Einstellungen der Buchungsinstanz auflisten';
$string['booking:skill_mod_booking_list_option_fields'] = 'KI-Skill: Buchungsoptionsfelder anzeigen';
$string['booking:skill_mod_booking_list_option_properties'] = 'KI-Skill: Eigenschaften von Buchungsoptionen auflisten';
$string['booking:skill_mod_booking_search_options'] = 'KI-Skill: Buchungsoptionen suchen';
$string['booking:skill_mod_booking_update_option'] = 'KI-Skill: Buchungsoption aktualisieren';
$string['booking:skill_mod_booking_update_option_field'] = 'KI-Skill: Buchungsoptionsfeld ändern';
$string['booking:skill_mod_booking_update_option_trainer'] = 'KI-Skill: Trainer:in einer Buchungsoption aktualisieren';
$string['booking:skill_mod_booking_update_rule_from_template'] = 'KI-Skill: Buchungsregel aus Vorlage aktualisieren';
$string['booking:subscribeusers'] = 'Für andere Teilnehmer:innen Buchungen durchführen';
$string['booking:updatebooking'] = 'Buchungen verwalten';
$string['booking:updatenotes'] = 'Buchungsnotizen bearbeiten';
$string['booking:view'] = 'Darf Buchungsinstanzen sehen';
$string['booking:viewallratings'] = 'Alle Bewertungen sehen';
$string['booking:viewanyrating'] = 'Alle Bewertungen sehen';
$string['booking:viewbookinghistory'] = 'Buchungshistorie im Buchungstracker sehen';
$string['booking:viewdocumentation'] = 'Buchungs-Dokumentation ansehen';
$string['booking:viewnotificationlistplaces'] = 'Anzahl der Plätze auf der Benachrichtigungsliste sehen';
$string['booking:viewperformance'] = 'Performance sehen';
$string['booking:viewrating'] = 'Gesamtbewertung sehen';
$string['booking:viewreports'] = 'Zugang um gewisse Buchungsberichte zu sehen';
$string['booking:viewscheduledmails'] = 'Geplante Mails ansehen';
$string['booking:viewsentmessages'] = 'Gesendete Nachrichten im Buchungstracker sehen';
$string['booking:viewteacherreports'] = 'Trainer:innen-Berichte von Buchungsinstanzen ansehen';
$string['booking:viewticketreport'] = 'Einlass-Übersicht (Dashboard) ansehen';
$string['booking_rulesexecutionfailed'] = 'Ausführung der Buchungsregel fehlgeschlagen';
$string['bookingaction'] = "Aktion";
$string['bookingactionadd'] = "Füge Aktion hinzu";
$string['bookingactionsheader'] = 'Aktionen nach der Buchung [EXPERIMENTELL]';
$string['bookingafteractionsfailed'] = 'Actions nach der Buchung gescheitert';
$string['bookingandcancelling'] = 'Buchen und Stornieren';
$string['bookinganswercancelled'] = 'Buchungsoption von/für Nutzer:in storniert';
$string['bookinganswerremovedfromwaitinglist'] = 'Nach Ablauf des Angebots von der Warteliste entfernt';
$string['bookinganswerremovedfromwaitinglistdesc'] = 'Nutzer:in mit ID {$a->relateduserid} wurde von der Warteliste der Buchungsoption mit ID {$a->objectid} entfernt, weil das Angebot abgelaufen ist.';
$string['bookinganswerupdated'] = 'Buchungsantwort aktualisiert';
$string['bookinganswerwaitingforconfirmation'] = 'Voranmeldung für Buchungsoption eingetroffen';
$string['bookinganswerwaitingforconfirmationdesc'] = 'Nutzer:in mit id {$a->relateduserid} hat sich für die Buchungsoption mit ID {$a->objectid} vorangemeldet.';
$string['bookingattachment'] = 'Anhang';
$string['bookingcampaign'] = 'Kampagne';
$string['bookingcampaigns'] = 'Booking: Kampagnen (PRO)';
$string['bookingcampaignssubtitle'] = 'Mit Kampagnen können Sie für einen festgelegten Zeitraum die Preise von ausgewählten
 Buchungsoptionen vergünstigen und das Buchungslimit für diesen Zeitraum erhöhen. Damit die Kampagnen funktionieren, muss der
 Moodle Cron-Job regelmäßig laufen.<br>
 Überschneidende Kampagnen werden addiert. Zwei 50% Kampagnen führen zu einem 25% Preis.';
$string['bookingcampaignswithbadge'] = 'Booking: Kampagnen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['bookingcategory'] = 'Kategorie';
$string['bookingchangedtext'] = 'Benachrichtigung bei Änderungen an der Buchung (geht nur an User, die bereits gebucht haben). Verwenden Sie den Platzhalter {changes} um die Änderungen anzuzeigen. 0 eingeben um Änderungsbenachrichtigungen auszuschalten.';
$string['bookingchangedtext_help'] = '0 eingeben um Änderungsbenachrichtigungen auszuschalten.';
$string['bookingchangedtextmessage'] = 'Ihre Buchung "{$a->title}" hat sich geändert.
Das ist neu:
{changes}
Klicken Sie auf den folgenden Link um die Änderung(en) und eine Übersicht über alle Buchungen zu sehen: {$a->bookinglink}
';
$string['bookingchangedtextsubject'] = 'Änderungsbenachrichtigung für {$a->title}';
$string['bookingclosingtime'] = 'Buchbar bis';
$string['bookingclosingtimerelativeautoapply'] = '⤷ Relativen Buchungsschluss bei neuen Buchungsoptionen automatisch anwenden';
$string['bookingclosingtimerelativeautoapply_desc'] = 'Wenn aktiviert, ist das Kontrollkästchen für den relativen Buchungsschluss beim Erstellen einer neuen Buchungsoption bereits vorausgewählt.';
$string['bookingcondition'] = "Bedingung";
$string['bookingconfirmationbutton'] = 'Buchungsbestätigung (Button)';
$string['bookingconfirmationlink'] = 'Link zur Buchungsbestätigung';
$string['bookingcustomfield'] = 'Benutzerdefinierte Felder für Buchungsoptionen';
$string['bookingdate'] = 'Buchungsdatum';
$string['bookingdebugmode'] = 'Booking-Debug-Modus';
$string['bookingdebugmode_desc'] = 'Der Booking-Debug-Modus sollte nur von Entwickler:innen aktiviert werden.';
$string['bookingdefaulttemplate'] = 'Wähle Template...';
$string['bookingdeleted'] = 'Ihre Buchung wurde erfolgreich storniert';
$string['bookingdetails'] = "Buchungsdetails";
$string['bookingduration'] = 'Dauer';
$string['bookingfailed'] = 'Buchung gescheitert';
$string['bookingfull'] = 'Ausgebucht';
$string['bookingfulldidntregister'] = 'Es wurden nicht alle Nutzer:innen übertragen, da die Option bereits ausgebucht ist!';
$string['bookinghistory'] = 'Buchungshistorie';
$string['bookingid'] = 'Buchungs-ID';
$string['bookingidfilter'] = 'Buchungsinstanz';
$string['bookingimages'] = 'Header-Bilder für Buchungsoptionen hochladen - diese müssen exakt den selben Namen haben, wie der jeweilige Wert, den das ausgewählte benutzerdefinierte Feld in der jeweiligen Buchungsoption hat.';
$string['bookingimagescustomfield'] = 'Benutzerdefiniertes Feld von Buchungsoptionen, mit dem die Header-Bilder gematcht werden';
$string['bookinginstance'] = 'Buchungsinstanz';
$string['bookinginstancename'] = 'Bezeichnung der Buchungsinstanz';
$string['bookinginstancetemplatename'] = 'Name der Buchungsinstanz-Vorlage';
$string['bookinginstancetemplatessettings'] = 'Booking: Vorlagen für Buchungsinstanzen';
$string['bookinginstanceupdated'] = 'Buchungsinstanz upgedated';
$string['bookinglink'] = "Buchungsinstanzlink";
$string['bookingmanagererror'] = 'Der angegebene Nutzername ist ungültig. Entweder existiert der/die Nutzer/in nicht oder es gibt mehrere Nutzer:innen mit dem selben Nutzernamen (Dies ist zum Beispiel der Fall, wenn Sie MNET und lokale Authentifizierung gleichzeitig aktiviert haben)';
$string['bookingmeanwhilefull'] = 'Leider hat inzwischen jemand anderer den letzten Platz gebucht';
$string['bookingname'] = 'Buchungsinstanzname';
$string['bookingnotopenyet'] = 'Ihr Event startet erst in {$a} Minuten. Dieser Link wird Sie ab 15 Minuten vor dem Event weiterleiten.';
$string['bookingopen'] = 'Offen';
$string['bookingopeningtime'] = 'Buchbar ab';
$string['bookingopeningtimerelativeautoapply'] = '⤷ Relativen Buchungsstart bei neuen Buchungsoptionen automatisch anwenden';
$string['bookingopeningtimerelativeautoapply_desc'] = 'Wenn aktiviert, ist das Kontrollkästchen für den relativen Buchungsstart beim Erstellen einer neuen Buchungsoption bereits vorausgewählt.';
$string['bookingoption'] = 'Buchungsoption';
$string['bookingoptionbooked'] = 'Buchungsoption gebucht';
$string['bookingoptionbookedotheruserdesc'] = 'Nutzer:in mit ID {$a->userid} hat Nutzer:in mit ID {$a->relateduserid} für die Buchung der Option Nr. {$a->objectid} gebucht.';
$string['bookingoptionbookedotheruserwaitinglistdesc'] = 'Nutzer:in mit ID {$a->userid} hat Nutzer:in mit ID {$a->relateduserid} für die Buchung der Option Nr. {$a->objectid} auf die Warteliste gebucht.';
$string['bookingoptionbookedsameuserdesc'] = 'Nutzer:in mit ID {$a->userid} hat die Buchung der Option Nr. {$a->objectid} gebucht.';
$string['bookingoptionbookedsameuserwaitinglistdesc'] = 'Nutzer:in mit ID {$a->userid} hat die Buchung der Option Nr. {$a->objectid} auf die Warteliste gebucht.';
$string['bookingoptionbookedviaautoenrol'] = 'Buchungsoption automatisch gebucht';
$string['bookingoptionbookedviaautoenroldesc'] = 'Nutzer:in mit ID {$a->userid} wurde in die Buchungsoption Nr. {$a->objectid} via Einschreibelink angemeldet';
$string['bookingoptioncalendarentry'] = '<a href="{$a}" class="btn btn-primary">Jetzt buchen...</a>';
$string['bookingoptioncanbecancelleduntil'] = 'Sie können bis zum {$a} stornieren.';
$string['bookingoptioncancelled'] = "Buchungsoption für alle storniert";
$string['bookingoptioncantbecancelledanymore'] = 'Stornierung war bis zum {$a} möglich.';
$string['bookingoptioncertificate'] = 'Buchungsoption';
$string['bookingoptioncompleted'] = 'Buchungsoption abgeschlossen';
$string['bookingoptionconfirmed'] = 'Buchungsoption bestätigt';
$string['bookingoptionconfirmed:description'] = 'Nutzer:in mit ID {$a->userid} hat Nutzer:in mit ID {$a->relateduserid} für die Buchung der Option Nr. {$a->objectid} freigeschaltet.';
$string['bookingoptionconfirmed:descriptionworkflow'] = 'Die Bestätigung erfolgte über den Workflow "{$a}".';
$string['bookingoptioncreated'] = 'Buchungsoption angelegt';
$string['bookingoptiondatecreated'] = 'Termin erstellt';
$string['bookingoptiondatedeleted'] = 'Termin gelöscht';
$string['bookingoptiondateupdated'] = 'Termin geändert';
$string['bookingoptiondefaults'] = 'Standard-Einstellungen für Buchungsoptionen';
$string['bookingoptiondefaultsdesc'] = 'Hier können Sie Standardwerte für die Erstellung von Buchungsoptionen setzen und diese gegebenenfalls sperren.';
$string['bookingoptiondeleted'] = 'Buchungsoption gelöscht';
$string['bookingoptiondenied'] = 'Buchungsoption verweigert';
$string['bookingoptiondenied:description'] = 'Nutzer:in mit ID {$a->userid} hat Nutzer:in mit ID {$a->relateduserid} für die Buchung der Option Nr. {$a->objectid} verweigert.';
$string['bookingoptiondescription'] = 'Beschreibung der Buchungsoption';
$string['bookingoptiondetaillink'] = 'Link zur Detailansicht der Buchungsoption';
$string['bookingoptionend'] = 'Ende der Buchungsoption';
$string['bookingoptionfreetobookagain'] = 'Wieder freie Plätze';
$string['bookingoptionimage'] = 'Header-Bild';
$string['bookingoptionmovedupfromwaitinglist'] = 'Von der Warteliste nachgerückt';
$string['bookingoptionmovedupfromwaitinglistdesc'] = 'Der Nutzer mit der ID {$a->relateduserid} ist von der Warteliste in die Buchungsliste nachgerückt.';
$string['bookingoptionname'] = 'Bezeichnung der Buchungsoption';
$string['bookingoptionnamewithoutprefix'] = 'Name (ohne Präfix)';
$string['bookingoptionprice'] = 'Preis';
$string['bookingoptionsall'] = 'Shortcode um alle Buchungsoptionen anzuzeigen.';
$string['bookingoptionsfromcondition'] = 'Shortcode um alle abgeschlossenen Kurse einer Zertifikatsbedingung zu rendern.';
$string['bookingoptionsfromconditionlist'] = 'Shortcode um alle abgeschlossenen Kurse einer Zertifikatsbedingung als Liste (type=ul, Standard) oder als Tabelle (type=table) zu rendern. Das Argument "fields" legt fest, was pro Buchungsoption in welcher Reihenfolge angezeigt wird: title, date (Abschlussdatum), teachers und die Kurznamen von benutzerdefinierten Feldern der Buchungsoption, z.B. fields=date,title,meinfeld,teachers. Mit headings=1 erhält die Tabelle eine Überschriftenzeile: benutzerdefinierte Felder mit ihrem Namen, die übrigen Felder mit „Buchungsoption“, „Abschlussdatum“ und „Referent:innen“. Die Spaltenbreiten der Tabelle richten sich nach der Länge der Texte; mit "widths" können sie in Prozent festgelegt werden, eine pro angezeigter Spalte, z.B. widths=30,50,20.';
$string['bookingoptionsfromconditionwithdate'] = 'Shortcode um alle abgeschlossenen Kurse einer Zertifikatsbedingung mit ihrem Abschlussdatum zu rendern.';
$string['bookingoptionsfromtemplatemenu'] = 'Neue Buchungsoption aus Vorlage erstellen';
$string['bookingoptionsmenu'] = 'Buchungsoptionen';
$string['bookingoptionstart'] = 'Start der Buchungsoption';
$string['bookingoptiontitle'] = 'Bezeichnung der Buchungsoption';
$string['bookingoptionuncompleted'] = 'Abschluss der Buchungsoption rückgängig gemacht';
$string['bookingoptionupdated'] = 'Buchungsoption aktualisiert';
$string['bookingoptionupdateddesc'] = 'Nutzer:in mit ID "{$a->userid}" hat Buchungsoption "{$a->objectid}" aktualisiert.';
$string['bookingoptionview'] = 'Shortcode, um den Buchungsbutton einer bestimmten Buchungsoption anzuzeigen.';
$string['bookingoptionwaitinglistbooked'] = 'Auf Warteliste gebucht';
$string['bookingorganizatorname'] = 'Name des Veranstalters';
$string['bookingpassed'] = 'Dieses Event ist nicht mehr aktiv.';
$string['bookingplacesenoughmessage'] = 'Noch Plätze verfügbar.';
$string['bookingplacesfullmessage'] = 'Ausgebucht.';
$string['bookingplacesinfotexts'] = 'Anzeige der Platzverfügbarkeit';
$string['bookingplacesinfotextsinfo'] = 'Wählen Sie aus, wie die Platzverfügbarkeit für Nutzer:innen angezeigt werden soll.';
$string['bookingplaceslowmessage'] = 'Nur noch wenige Plätze verfügbar!';
$string['bookingplaceslowpercentage'] = 'Buchungsplätze: Prozentsatz für "Nur noch wenige Plätze verfügbar"-Nachricht';
$string['bookingplaceslowpercentagedesc'] = 'Wenn die Anzahl verbookingstrackerpresencecounterfügbarer Buchungsplätze diesen Prozentsatz erreicht oder unter diesen Prozentsatz sinkt, wird eine Nachricht angezeigt, dass nur noch wenige Plätze verfügbar sind.';
$string['bookingplacesplacesleft'] = '{$a} freie Plätze';
$string['bookingplacesplacesoneleft'] = '1 freier Platz';
$string['bookingplacesunlimitedmessage'] = 'Unbegrenzte Plätze';
$string['bookingpoints'] = 'Kurspunkte';
$string['bookingpolicy'] = 'Buchungsbedingungen - Booking Policy';
$string['bookingpolicyagree'] = 'Ich habe die Buchungsbedingungen gelesen und erkläre mich damit einverstanden.';
$string['bookingpolicynotchecked'] = 'Sie haben die Buchungsbedingungen nicht akzeptiert.';
$string['bookingpollurl'] = 'Link zur Umfrage';
$string['bookingpollurlteachers'] = 'Link zur Trainer:innen-Umfrage';
$string['bookingpricecategory'] = 'Preiskategorie"';
$string['bookingpricecategoryinfo'] = 'Definieren Sie den Namen der Preiskategorie, zum Beispiel "Studierende"';
$string['bookingpricesettings'] = 'Preis-Einstellungen';
$string['bookingpricesettings_desc'] = 'Individuelle Einstellungen für die Preise von Buchungen.';
$string['bookingreportlink'] = 'Link zum Buchungsberichts';
$string['bookingrule'] = 'Regel';
$string['bookingruleaction'] = "Aktion der Regel";
$string['bookingruleapply'] = "Regel anwenden";
$string['bookingruleapplydesc'] = "Entfernen Sie den Haken, wenn Sie die Regel deaktivieren möchten.";
$string['bookingrulecondition'] = "Kondition der Regel";
$string['bookingruledeactivate'] = "Regel für diese Buchungsoption <b>deaktivieren</b>";
$string['bookingruleisactive'] = "Regel ist aktiv und wird angewandt";
$string['bookingruleisnotactive'] = "Regel ist nicht aktiv und wird nicht angewandt";
$string['bookingrules'] = 'Buchungsregeln';
$string['bookingrulesnootherfound'] = 'Keine anderen Regeln gefunden';
$string['bookingrulesothercontextheading'] = 'Link zu Regeln in anderen Kontexten';
$string['bookingruletemplate'] = 'Vorgefertigte Templates für Regeln deaktivieren';
$string['bookingruletemplates'] = 'Lade eine Template-Regel';
$string['bookingruletemplatesactive'] = 'Vorgefertigte Templates für Regeln aktivieren';
$string['bookings'] = 'Buchungen';
$string['bookingsaved'] = '<b>Vielen Dank für Ihre Buchung!</b> <br /> Ihre Buchung wurde erfolgreich gespeichert und ist somit abgeschlossen. Sie können nun weitere Online-Seminare buchen oder bereits getätigte Buchungen verwalten';
$string['bookingsettings'] = 'Booking: Einstellungen';
$string['bookingstatusbooked'] = 'Gebucht';
$string['bookingstatusdeleted'] = 'Gelöscht';
$string['bookingstatusonnotificationlist'] = 'Auf der Benachrichtigungsliste';
$string['bookingstatusonwaitinglist'] = 'Auf der Warteliste';
$string['bookingstatuspreviouslybooked'] = 'Bereits gebucht';
$string['bookingstatusreserved'] = 'Reserviert';
$string['bookingstracker'] = "Buchungstracker";
$string['bookingstrackerdefault'] = 'Buchungstracker statt „Buchungen verwalten“';
$string['bookingstrackerdefault_desc'] = 'Links auf die gebuchten Nutzer:innen einer Buchungsoption (Optionsmenü, Navigation, Optionslisten, Platzhalter in E-Mails, Log-Einträge, Zurück-Links) führen zum Buchungstracker statt zur alten Seite „Buchungen verwalten“. „Buchungen verwalten“ bleibt erreichbar und verlinkt auf den Buchungstracker.';
$string['bookingstrackerdelete'] = 'Abmelden';
$string['bookingstrackerdisableoptiondatelevel'] = 'Keine Erfassung pro Termin im Buchungstracker';
$string['bookingstrackerdisableoptiondatelevel_desc'] = 'Standardmäßig hat der Buchungstracker für jeden Termin einer Buchungsoption eine eigene Ansicht, in der Anwesenheit und Notizen pro Termin erfasst werden. Aktivieren Sie diese Einstellung, wenn die Anwesenheit nur für die gesamte Buchungsoption erfasst werden soll: Die Terminauswahl und die Ansicht eines einzelnen Termins stehen dann nicht mehr zur Verfügung (Links auf einen Termin führen zur Buchungsoption), und der Anwesenheitszähler, der die Anwesenheiten der Termine zählt, wird ausgeblendet. Bereits für Termine gespeicherte Anwesenheiten und Notizen bleiben erhalten und werden wieder angezeigt, sobald die Einstellung deaktiviert wird. Der Ticket-Scanner ist davon nicht betroffen.';
$string['bookingstrackerdownloadtoolarge'] = 'Der Download ist fehlgeschlagen, voraussichtlich weil die Tabelle zu viele Zeilen enthält. Schränken Sie die Tabelle mit der Suche oder den Filtern auf weniger Zeilen ein und starten Sie den Download erneut.';
$string['bookingstrackerdownloadtoolargerows'] = 'Der Download ist fehlgeschlagen, voraussichtlich weil die Tabelle zu viele Zeilen enthält ({$a}). Schränken Sie die Tabelle mit der Suche oder den Filtern auf weniger Zeilen ein und starten Sie den Download erneut.';
$string['bookingstrackermessagesender'] = 'Absender von Nachrichten aus dem Buchungstracker';
$string['bookingstrackermessagesender:bookingmanager'] = 'Buchungsverwalter:in der Buchungsinstanz (Standard)';
$string['bookingstrackermessagesender:currentuser'] = 'Eingeloggte:r Nutzer:in (Person, die die Nachricht tatsächlich sendet)';
$string['bookingstrackermessagesender_desc'] = 'Diese Person wird als Absender:in der Nachrichten verwendet, die aus dem Buchungstracker gesendet werden ("Nachricht senden", "E-Mail an Trainer:innen", "E-Mail an Kontaktperson(en)"). Empfänger:innen können so direkt der richtigen Person antworten. Ist kein:e gültige:r Buchungsverwalter:in gesetzt, wird die eingeloggte Person als Absender:in verwendet.';
$string['bookingstrackeroptiondateleveldisabled'] = 'Auf dieser Website werden Buchungen nicht pro Termin erfasst. Der Buchungstracker zeigt stattdessen die gesamte Buchungsoption.';
$string['bookingstrackerpresencecounter'] = 'Anwesenheiten zählen';
$string['bookingstrackerpresencecounter_desc'] = 'Zähler anzeigen, der die Gesamtzahl der Anwesenheiten anzeigt.
Definieren Sie in der nächsten Einstellung, welcher Anwesenheitsstatus gezählt werden soll.';
$string['bookingstrackerpresencecountervaluetocount'] = 'Anwesenheitsstatus, der gezählt werden soll';
$string['bookingstrackerpresencecountervaluetocount_desc'] = 'Die Anzahl der Anwesenheiten wird für den ausgewählten Status gezählt und im Buchungstracker angezeigt.';
$string['bookingstrackersetrating'] = 'Nutzer:innen bewerten';
$string['bookingstrackerswitchviewtypetoanswers'] = 'Jede Buchung einzeln anzeigen';
$string['bookingstrackerswitchviewtypetooptions'] = 'Buchungen pro Buchungsoption zusammenfassen';
$string['bookingstrackertriggercertificate'] = 'Zertifikat(e) generieren';
$string['bookingsubbooking'] = "Zusatzbuchungen";
$string['bookingsubbookingadd'] = 'Füge eine Zusatzbuchung hinzu';
$string['bookingsubbookingdelete'] = 'Lösche Zusatzbuchung';
$string['bookingsubbookingedit'] = 'Bearbeite';
$string['bookingsubbookingsheader'] = "Zusatzbuchungen";
$string['bookingtags'] = 'Schlagwörter';
$string['bookingtext'] = 'Buchungsbeschreibung';
$string['bookingticketcheckinstatus'] = 'Präsenzstatus beim Einlass';
$string['bookingticketcheckinstatus_desc'] = 'Der Präsenzstatus, den ein erfolgreicher Ticket-Scan setzt. Bewusst getrennt vom Status halten, der Abschlusszertifikate auslöst, damit ein Einlass kein zweites Zertifikat erzeugt.';
$string['bookingticketcounterhint'] = 'Der Präsenzzähler des Buchungstrackers zählt einen anderen Präsenzstatus als den, der beim Einlass gesetzt wird. Mit dem Scanner eingelassene Termine werden erst gezählt, wenn „Zu zählender Präsenzstatus“ und „Präsenzstatus beim Einlass“ übereinstimmen.';
$string['bookingticketcreatetemplate'] = 'Beispiel-Ticketvorlage';
$string['bookingticketcreatetemplate_desc'] = 'Legt ein fertiges Ticket-Design bei den Zertifikatsvorlagen an. Sie können es anschließend in einer Buchungsoption auswählen oder duplizieren und das Layout anpassen.';
$string['bookingticketcreatetemplatebutton'] = 'Beispiel-Ticketvorlage anlegen';
$string['bookingticketcreatetemplatedone'] = 'Die Beispiel-Ticketvorlage „{$a}“ existiert bereits.';
$string['bookingticketduplicatewindow'] = 'Warnfenster für Doppel-Scan (Sekunden)';
$string['bookingticketduplicatewindow_desc'] = 'Wird derselbe Code innerhalb dieser Sekundenzahl nach einem bestätigten Einlass erneut gescannt, wird „bereits geprüft“ angezeigt statt erneut zu verarbeiten. Ein abgelehntes Ticket kann sofort erneut gescannt werden.';
$string['bookingticketheading'] = 'Eintrittstickets';
$string['bookingticketheading_desc'] = 'Bei erfolgreicher Buchung ein personalisiertes PDF-Ticket mit QR-Code erstellen, am Einlass prüfen und bei Stornierung entwerten. Welches Design ein Ticket verwendet, wird je Buchungsoption im Abschnitt „Ticketing“ eingestellt. Der Versand wird über eine Buchungsregel mit der Aktion „Ticket senden“ konfiguriert. Benötigt tool_certificate.';
$string['bookingticketidentityfields'] = 'Beim Scan angezeigte Identitätsdaten';
$string['bookingticketidentityfields_desc'] = 'Die Daten der Ticketinhaberin bzw. des Ticketinhabers, die der Scanner anzeigt, damit das Einlasspersonal sie mit der Person an der Tür vergleichen kann, z. B. Profilbild, Name, Geburtsdatum oder Geschlecht (benutzerdefinierte Profilfelder). Wird bei personalisierten Tickets und bei Optionen mit Identitätsprüfung angezeigt.';
$string['bookingticketon'] = 'Eintrittstickets aktivieren';
$string['bookingticketon_desc'] = 'Wenn aktiviert, steht im Formular der Buchungsoption der Abschnitt „Ticketing“ zur Verfügung. Für jede erfolgreiche Buchung einer Option mit ausgewähltem Ticket-Design wird ein Ticket erstellt.';
$string['bookingticketserialscan'] = 'Serien-Scan-Modus';
$string['bookingticketserialscan_desc'] = 'Nach jedem bestätigten oder abgelehnten Ticket automatisch zur Kamera zurückkehren, damit eine Warteschlange ohne weitere Interaktion gescannt werden kann. Wenn deaktiviert, stoppt der Scanner nach jedem Ticket.';
$string['bookingtimeabsolutemode'] = 'Absolutes Datum/Zeit (festgelegt)';
$string['bookingtimeclosingabsolutedate'] = 'Buchung schließt am (absolutes Datum)';
$string['bookingtimeclosingrelativeduration'] = 'Zeitpunkt zum Schließen der Buchung';
$string['bookingtimenomode'] = 'Keine Einschränkung';
$string['bookingtimeopeningabsolutedate'] = 'Buchung öffnet am (absolutes Datum)';
$string['bookingtimeopeningrelativeduration'] = 'Zeitpunkt zum Öffnen der Buchung';
$string['bookingtimerelativebeforeafter'] = 'Vor oder nach dem ausgewählten Datum';
$string['bookingtimerelativedatefield'] = 'Relativ zu';
$string['bookingtimerelativedefaultclosingbeforeafter'] = '⤷ Standard für relatives Buchungsschließen: Vor/Nach';
$string['bookingtimerelativedefaultclosingbeforeafter_desc'] = 'Standardauswahl für Vor/Nach, die für den relativen Buchungsschluss vorausgefüllt wird.';
$string['bookingtimerelativedefaultclosingdatefield'] = '⤷ Standard-Datumsfeld für relativen Buchungsschluss';
$string['bookingtimerelativedefaultclosingdatefield_desc'] = 'Standard-Datumsfeld, das für den relativen Buchungsschließzeitpunkt vorausgefüllt wird.';
$string['bookingtimerelativedefaultclosingduration'] = '⤷ Standarddauer für relatives Buchungsschließen';
$string['bookingtimerelativedefaultclosingduration_desc'] = 'Standarddauer, die für den relativen Buchungsschluss vorausgefüllt wird.';
$string['bookingtimerelativedefaultopeningbeforeafter'] = '⤷ Standard für relatives Buchungsöffnen: Vor/Nach';
$string['bookingtimerelativedefaultopeningbeforeafter_desc'] = 'Standardauswahl für Vor/Nach, die für den relativen Buchungsöffnungszeitpunkt vorausgefüllt wird.';
$string['bookingtimerelativedefaultopeningdatefield'] = '⤷ Standard-Datumsfeld für relativen Buchungsöffnung';
$string['bookingtimerelativedefaultopeningdatefield_desc'] = 'Standard-Datumsfeld, das für den relativen Buchungsöffnungszeitpunkt vorausgefüllt wird.';
$string['bookingtimerelativedefaultopeningduration'] = '⤷ Standarddauer für relatives Buchungsöffnen';
$string['bookingtimerelativedefaultopeningduration_desc'] = 'Standarddauer, die für den relativen Buchungsöffnungszeitpunkt vorausgefüllt wird.';
$string['bookingtimerelativeenabled'] = 'Relativen Buchungszeit-Modus aktivieren';
$string['bookingtimerelativeenabled_desc'] = 'Wenn aktiviert, kann die Buchungszeit-Bedingung relativ zum Start der Buchungsoption konfiguriert werden. Wenn deaktiviert, stehen nur absolute Buchungsstart-/Buchungsenddaten zur Verfügung (Legacy-Verhalten).';
$string['bookingtimerelativemode'] = 'Relativ zu einem Datumsfeld';
$string['bookingtimerelativeneedsdates'] = 'Der relative Buchungszeitpunkt erfordert mindestens einen Optionstermin. Er kann nicht bei Selbstlernkursen oder Optionen ohne Termine verwendet werden.';
$string['bookinguseastemplate'] = 'Setze diese Regel als Template';
$string['booknow'] = 'Jetzt buchen';
$string['bookondetail'] = 'Mehr Info';
$string['bookonlyondetailspage'] = 'Buchen nur auf der Detailseite der Buchungsoption';
$string['bookonlyondetailspage_desc'] = 'Das bedeutet, dass das Buchen nicht aus der Liste heraus möglich ist, sondern nur von der Detailseite der Buchungsoption.';
$string['bookotheroptions'] = 'Optionen buchen';
$string['bookotheroptionsconditionsblock'] = 'Nur buchen, wenn alle Bedingungen eingehalten sind';
$string['bookotheroptionsforce'] = "Umgang mit bestehenden Einschränkungen dieser Optionen";
$string['bookotheroptionsforcebooking'] = 'Immer buchen';
$string['bookotheroptionsnooverbooking'] = 'Nur buchen, wenn Plätze frei sind';
$string['bookotheroptionsselect'] = 'In weitere Buchungsoptionen einschreiben';
$string['bookotherusers'] = 'Buchung für andere Nutzer:innen durchführen';
$string['bookotherusersavailability'] = 'Verfügbarkeitsbedingungen beim Buchen für andere';
$string['bookotherusersavailability:block'] = 'Buchung blockieren, wenn Verfügbarkeitsbedingungen nicht erfüllt sind';
$string['bookotherusersavailability:ignore'] = 'Verfügbarkeitsbedingungen ignorieren';
$string['bookotherusersavailability:warn'] = 'Warnung anzeigen, die bestätigt werden muss';
$string['bookotherusersavailability_desc'] = 'Legt fest, wie die Seite "Buchung für andere Nutzer:innen durchführen" mit Verfügbarkeitsbedingungen einer Buchungsoption umgeht, die ausgewählte Nutzer:innen nicht erfüllen. Standardmäßig werden Verfügbarkeitsbedingungen beim Buchen für andere ignoriert.';
$string['bookotherusersavailabilityblocked'] = 'Folgende Nutzer:innen wurden nicht gebucht, weil sie die Verfügbarkeitsbedingungen dieser Buchungsoption nicht erfüllen: {$a}';
$string['bookotherusersavailabilitybookanyway'] = 'Trotzdem buchen';
$string['bookotherusersavailabilitywarning'] = 'Folgende Nutzer:innen erfüllen die Verfügbarkeitsbedingungen dieser Buchungsoption nicht:';
$string['bookotherusersavailabilitywarningconfirm'] = 'Möchten Sie die ausgewählten Nutzer:innen trotzdem buchen?';
$string['bookotheruserslimit'] = 'Max. Anzahl an Buchungen, die ein:e der Buchungsoption zugewiesene:r Trainer:in vornehmen kann';
$string['booktootherbooking'] = 'Nutzer:innen umbuchen / zu anderer Buchungsoption hinzufügen';
$string['bookusers'] = 'Feld für den Import, um Nutzer:innen zu buchen';
$string['bookuserswithoutcompletedactivity'] = 'Benutzer:innen ohne abgeschlossene Aktivität buchen';
$string['bookwithcredit'] = '{$a} Credit';
$string['bookwithcreditperslot'] = '{$a} Credit pro Slot';
$string['bookwithcredits'] = '{$a} Credits';
$string['bookwithcreditsactive'] = "Buchen mit Guthaben/Credits";
$string['bookwithcreditsactive_desc'] = "Nutzer:innen mit Guthaben/Credits sehen keinen Preis, sondern können mit ihren Credits buchen.";
$string['bookwithcreditsperslot'] = '{$a} Credits pro Slot';
$string['bookwithcreditsprofilefield'] = "Benutzerdefiniertes Profilfeld für Guthaben/Credits";
$string['bookwithcreditsprofilefield_desc'] = "Um die Funktion nutzen zu können, muss es ein Profilfeld geben, in dem die Credits der Nutzer:innen hiinterlegt werden können.
<span class='text-danger'><b>Achtung:</b> Dieses Feld sollte von den Nutzer:innen nicht bearbeitet werden können.</span>";
$string['bookwithcreditsprofilefieldoff'] = 'Nicht anzeigen';
$string['bopathtoscript'] = "Pfad zur REST-Skript";
$string['bosecrettoken'] = "Sicherheits-Token";
$string['bosslverify'] = "SSL-Zertifikat prüfen";
$string['bosslverify_desc'] = "Das TLS-Zertifikat des Ziels prüfen (empfohlen für externe HTTPS-Endpunkte).";
$string['bstcourse'] = 'Kurs';
$string['bstcoursestarttime'] = 'Datum / Uhrzeit';
$string['bstinstitution'] = 'Institution';
$string['bstlink'] = 'Anzeigen';
$string['bstlocation'] = 'Ort';
$string['bstmanageresponses'] = 'Buchungen verwalten';
$string['bstparticipants'] = 'Teilnehmer:innen';
$string['bstteacher'] = 'Trainer:in(nen)';
$string['bsttext'] = 'Buchungsoption';
$string['bstwaitinglist'] = 'Auf Warteliste';
$string['btnbooknowname'] = 'Bezeichnung des Buttons "Jetzt buchen"';
$string['btncacname'] = 'Bezeichnung des Buttons "Aktivitätsabschluss bestätigen"';
$string['btncancelname'] = 'Bezeichnung des Buttons "Buchung stornieren"';
$string['btnviewavailable'] = "Verfügbare Optionen anzeigen";
$string['bulkcheckactive'] = 'Diese Regel auf Massenversand prüfen';
$string['bulkcheckactive_help'] = 'Die Mails dieser Regel werden zurückgestellt und gestoppt, wenn ungewöhnlich viele davon auf einmal rausgehen sollen. Die Mails warten dann, bis jemand sie verschickt oder löscht. Wie lange zurückgestellt wird und über welchen Zeitraum gezählt wird, ist für alle Regeln gleich und wird in den Plugin-Einstellungen festgelegt.';
$string['bulkcheckactive_label'] = 'Die Mails dieser Regel stoppen, wenn zu viele auf einmal rausgehen';
$string['bulkcheckblockedbody'] = 'Die Regel "{$a->rule}" wollte {$a->count} Mails verschicken. Das ist mehr als das eingestellte Limit von {$a->limit} pro {$a->period}, daher wurde keine davon verschickt. Sie sind zurückgestellt und warten auf eine Entscheidung: {$a->link}';
$string['bulkcheckblockedsubject'] = 'Massenversand blockiert: {$a->rule}';
$string['bulkcheckdelay'] = 'Massenversand-Prüfung: Verzögerung';
$string['bulkcheckdelay_desc'] = 'Wie lange eine geprüfte Mail zurückgehalten wird, damit sich der Rest des Massenversands ansammeln kann, bevor etwas verschickt wird. Eine Buchungsregel reiht ihren gesamten Massenversand in einem Durchgang ein, daher muss das nur diesen Durchgang plus einen Cron-Lauf abdecken: zwei Minuten reichen für die meisten Websites. Höher stellen, wenn eine Regel auf einmal mehr als ein paar tausend Personen anschreiben kann. Dauert das Einreihen länger als diese Zeit, oder ist sie auf null gestellt, geht höchstens das Limit raus, bevor der Rest gestoppt wird.';
$string['bulkcheckdeletedoption'] = 'gelöschte Buchungsoption #{$a}';
$string['bulkcheckdeletedrule'] = 'gelöschte Regel #{$a}';
$string['bulkcheckdismissall'] = 'Alle {$a} löschen';
$string['bulkcheckdismissallbody'] = 'Jede zurückgestellte Mail dieser Liste wird gelöscht und nie verschickt - nicht nur die auf dem Bildschirm. Filter und Suche werden dabei nicht berücksichtigt.';
$string['bulkcheckdismissbody'] = 'Diese Mails werden nie verschickt: <br> "{$a->data}"';
$string['bulkcheckdismissed'] = '{$a} Mail(s) wurden verworfen. Sie werden nicht verschickt.';
$string['bulkcheckdismissselected'] = 'Ausgewählte löschen';
$string['bulkcheckdismisssubmit'] = 'Löschen';
$string['bulkcheckdismisstitle'] = 'Diese zurückgestellten Mails verwerfen?';
$string['bulkcheckduecolumn'] = 'Fällig';
$string['bulkcheckemailcolumn'] = 'E-Mail';
$string['bulkcheckenabled'] = 'Regel-Mails auf Massenversand prüfen';
$string['bulkcheckenabled_desc'] = 'Mails von Buchungsregeln, für die die Massenversand-Prüfung eingestellt ist, werden zurückgestellt und gestoppt, wenn ungewöhnlich viele davon auf einmal verschickt werden sollen. Die gestoppten Mails warten auf eine manuelle Freigabe und die eingestellten Nutzer:innen werden informiert. Geprüft werden nur Mails, die von Buchungsregeln verschickt werden; von Hand verschickte Nachrichten, Umfrage-Links und Warteliste-Mails nicht. Solange diese Einstellung aus ist, werden alle Regel-Mails sofort verschickt.';
$string['bulkchecklimit'] = 'Erlaubte Sendungen pro Zeitraum';
$string['bulkchecknotifyusers'] = 'Wer über einen blockierten Massenversand informiert wird';
$string['bulkchecknotifyusers_desc'] = 'Diese Nutzer:innen erhalten die Warnung, wenn ein Massenversand blockiert wird, und die tägliche Erinnerung, solange Mails zurückgestellt sind. Leer lassen, um alle Administrator:innen zu informieren.';
$string['bulkcheckoldestcolumn'] = 'Wartet';
$string['bulkcheckoptioncolumn'] = 'Buchungsoption';
$string['bulkcheckparked'] = 'Zurückgestellte Regel-Mails';
$string['bulkcheckparkeddescription'] = 'Mails verschicken oder löschen, die die Massenversand-Prüfung gestoppt hat';
$string['bulkcheckparkedintro'] = 'Diese Mails wurden gestoppt, weil zu viele davon auf einmal rausgehen sollten. Wählen Sie die aus, die doch rausgehen sollen, und verschicken Sie sie - oder erledigen Sie die ganze Liste auf einmal. Eine freigegebene Mail wird vor dem Versand noch einmal geprüft: Wurde ihre Regel inzwischen geändert oder gelöscht, wird sie nicht verschickt.';
$string['bulkcheckparkedwarning'] = '{$a} Mail(s) wurden von der Massenversand-Prüfung zurückgestellt und warten auf eine Entscheidung.';
$string['bulkcheckperiod'] = 'Massenversand-Prüfung: Zeitraum';
$string['bulkcheckperiod_desc'] = 'Der Zeitraum, über den die Sendungen einer Regel gezählt werden. Wird das Limit darin überschritten, wird der gesamte Massenversand zurückgestellt statt verschickt.';
$string['bulkcheckreleaseall'] = 'Alle {$a} verschicken';
$string['bulkcheckreleaseallbody'] = 'Jede zurückgestellte Mail dieser Liste wird verschickt - nicht nur die auf dem Bildschirm. Filter und Suche werden dabei nicht berücksichtigt. Mails, deren Regel inzwischen geändert oder gelöscht wurde, werden nicht verschickt.';
$string['bulkcheckreleasebody'] = 'Diese Mails werden verschickt: <br> "{$a->data}"';
$string['bulkcheckreleasequeued'] = '{$a} Mail(s) eingereiht. Sie gehen mit dem nächsten Cron-Lauf raus.';
$string['bulkcheckreleasesubmit'] = 'Verschicken';
$string['bulkcheckreleasetitle'] = 'Diese zurückgestellten Mails doch verschicken?';
$string['bulkcheckreminderbody'] = '{$a->total} Mail(s) in {$a->bursts} Massenversand(en) sind noch zurückgestellt und wurden nicht verschickt. Geben Sie sie frei, wenn sie doch rausgehen sollen, oder löschen Sie sie, um diese Erinnerung zu beenden.';
$string['bulkcheckreminderline'] = '{$a->rule} (Regel {$a->ruleid}): {$a->parked} zurückgestellt, wartet seit {$a->waiting}';
$string['bulkcheckremindersubject'] = '{$a->total} Regel-Mail(s) weiterhin zurückgestellt';
$string['bulkcheckrulecolumn'] = 'Regel';
$string['bulkcheckscopedintro'] = 'Es werden nur die zurückgestellten Mails der Regel "{$a}" angezeigt, und die beiden Schaltflächen, die auf alles wirken, wirken nur auf diese Regel.';
$string['bulkchecksendselected'] = 'Ausgewählte verschicken';
$string['bulkcheckshowallrules'] = 'Alle zurückgestellten Mails anzeigen';
$string['bulkcheckusercolumn'] = 'Empfänger:in';
$string['bulkcheckwaiting'] = 'seit {$a}';
$string['bulkoperations'] = 'Zeige Liste von Buchungsoptionen um Massenoperationen zu ermöglichen';
$string['bulkoperationsbutton'] = 'Feld laden, um es für alle ausgewählten Buchungsoptionen zu bearbeiten';
$string['bulkoperationsheader'] = 'Daten der ausgewählten Buchungsoptionen überschreiben';
$string['bulkoperationspro'] = 'Bulk-Operationen (PRO)';
$string['bulkoperationsqueued'] = 'Die Änderungen an {$a} Buchungsoption(en) werden im Hintergrund durchgeführt. Dies kann eine Weile dauern.';
$string['bulkoperationstab'] = 'Bulk-Operationen';
$string['cachedef_bookedusertable'] = 'Gebuchte Nutzer:innen-Tabelle (Cache)';
$string['cachedef_bookinganswers'] = 'Boooking Antworten (Cache)';
$string['cachedef_bookinghistorytable'] = 'Buchungshistorie (Cache)';
$string['cachedef_bookingoptions'] = 'Buchungsoptionen (Cache)';
$string['cachedef_bookingoptionsanswers'] = 'Buchungen von Buchungsoptionen (Cache)';
$string['cachedef_bookingoptionsettings'] = 'Settings für Buchungsoptionen (Cache)';
$string['cachedef_bookingoptionstable'] = 'Tabelle mit gesamten SQL-Abfragen (Cache)';
$string['cachedef_bulkcheckconfig'] = 'Massenversand-Prüfung: Konfiguration (Cache)';
$string['cachedef_bulkcheckmails'] = 'Massenversand-Prüfung: zurückgestellte Mails (Cache)';
$string['cachedef_cachedautocreatecategorymap'] = 'Mit Buchungsinstanzen verknüpfte Kursbereiche (Cache)';
$string['cachedef_cachedbookinginstances'] = 'Buchungsinstanzen (Cache)';
$string['cachedef_cachedpricecategories'] = 'Preiskategorien in Booking (Cache)';
$string['cachedef_cachedprices'] = 'Standardpreise in Booking (Cache)';
$string['cachedef_cachedsemesters'] = 'Semester (Cache)';
$string['cachedef_cachedteachersjournal'] = 'Vertretungen & Absagen (Cache)';
$string['cachedef_competenciesshortnamescache'] = 'Kurznamen von Kompetenzen (Cache)';
$string['cachedef_conditionforms'] = 'Condition Forms (Cache)';
$string['cachedef_confirmbooking'] = 'Buchung bestätigt (Cache)';
$string['cachedef_customfields'] = 'Benutzerdefinierte Felder (Cache)';
$string['cachedef_customformuserdata'] = 'Benutzerdefiniertes Formular - Nutzerdaten (Cache)';
$string['cachedef_electivebookingorder'] = 'Elective booking order (Cache)';
$string['cachedef_eventlogtable'] = 'Eventlog-Tabelle (Cache)';
$string['cachedef_mybookingoptionstable'] = 'Meine Buchungsoptionen (Cache)';
$string['cachedef_scheduledmailscache'] = 'Geplante E-Mails (Cache)';
$string['cachedef_slotrulepricesbyoption'] = 'Slot-Regelpreise pro Option (Cache)';
$string['cachedef_slotrulesbyoption'] = 'Slot-Regeln pro Option (Cache)';
$string['cachedef_sqlfilterrelevance'] = 'Referenzierte Werte der SQL-Verfügbarkeitsfilter-Bedingungen (Cache)';
$string['cachedef_subbookingforms'] = 'Subbooking Forms (Cache)';
$string['cachedef_syncrulecourses'] = 'Kurse mit Synchronisation der Kurseinschreibungen (Cache)';
$string['cachedef_syncrules'] = 'Synchronisations-Regeln (Cache)';
$string['cachedef_trialnonce'] = 'Test-Nonce (Cache)';
$string['cachedef_usercompetenciescache'] = 'Kompetenzen von Nutzer:innen (Cache)';
$string['cachedef_usercoursestate'] = 'Kursstatus von Nutzer:innen: Einschreibungen und Abschlüsse (Cache)';
$string['cachedef_usercoursestaterequest'] = 'Kursstatus von Nutzer:innen, Request-Ebene (Cache)';
$string['cachedef_userpurchases'] = 'Von Nutzer:innen bezahlte Preise für Buchungsoptionen (Cache)';
$string['cachereport'] = 'Booking: Cache-Report';
$string['cachereportactioncheckcron'] = 'Prüfen Sie, ob Cron und Adhoc-Tasks auf dieser Website ausgeführt werden.';
$string['cachereportactioncontactwb'] = 'Bitte kontaktieren Sie Wunderbyte zur Analyse.';
$string['cachereportactionredis'] = 'Erwägen Sie, die betroffenen Cache-Definitionen einem Redis-Store mit maxmemory und einer allkeys-lru-Eviction-Policy zuzuordnen, und kontaktieren Sie Wunderbyte.';
$string['cachereportdaybucket'] = 'Erfasster Tages-Bucket des Buchungszeit-Filters';
$string['cachereportdistinctstems'] = 'Unterschiedliche Cache-Key-Stämme in der Stichprobe';
$string['cachereportfilteractive'] = 'SQL-Verfügbarkeitsfilter aktiv';
$string['cachereportfindingentrysizecritical'] = 'Es werden sehr große Cache-Objekte gespeichert (durchschnittliche Eintragsgröße {$a}).';
$string['cachereportfindingentrysizeok'] = 'Die Größen der Cache-Einträge sind unauffällig (größte durchschnittliche Eintragsgröße {$a}).';
$string['cachereportfindingentrysizewarning'] = 'Es werden große Cache-Objekte gespeichert (durchschnittliche Eintragsgröße {$a}).';
$string['cachereportfindingkeysharingcritical'] = 'Nahezu jede erfasste Person erzeugt eigene Cache-Einträge ({$a} unterschiedliche Key-Stämme). Die Caches wachsen mit der Anzahl der Benutzer:innen.';
$string['cachereportfindingkeysharingok'] = 'Cache-Keys werden gut zwischen den Benutzer:innen geteilt ({$a} unterschiedliche Key-Stämme).';
$string['cachereportfindingkeysharingwarning'] = 'Cache-Keys werden nur teilweise zwischen den Benutzer:innen geteilt ({$a} unterschiedliche Key-Stämme).';
$string['cachereportfindingquerytimecritical'] = 'Die gefilterte Options-Abfrage ist sehr langsam ({$a} ms).';
$string['cachereportfindingquerytimeok'] = 'Die gefilterte Options-Abfrage ist schnell ({$a} ms).';
$string['cachereportfindingquerytimewarning'] = 'Die gefilterte Options-Abfrage wird langsam ({$a} ms).';
$string['cachereportfindingrolloverok'] = 'Die tägliche Bereinigung der datierten Tabellen-Caches ist auf aktuellem Stand.';
$string['cachereportfindingrolloverwarning'] = 'Die tägliche Bereinigung der datierten Tabellen-Caches scheint hinterherzuhinken (erfasster Tages-Bucket {$a->bucket}, ausstehende Purge-Tasks {$a->tasks}).';
$string['cachereportfindingtotalsizecritical'] = 'Die betroffenen Cache-Definitionen sind insgesamt sehr groß ({$a}).';
$string['cachereportfindingtotalsizeok'] = 'Die Gesamtgröße der betroffenen Cache-Definitionen ist unauffällig ({$a}).';
$string['cachereportfindingtotalsizewarning'] = 'Die betroffenen Cache-Definitionen werden insgesamt groß ({$a}).';
$string['cachereporthits'] = 'Cache-Treffer';
$string['cachereportinactive'] = 'Der SQL-Verfügbarkeitsfilter ist nicht aktiv, es gibt nichts zu erfassen.';
$string['cachereportintro'] = 'Dieser Bericht misst, wie sich die Caches der Buchungsoptions-Tabelle auf dieser Website verhalten: wie gut Cache-Keys zwischen den Benutzer:innen geteilt werden, wie viele Optionen den SQL-Verfügbarkeitsfilter verwenden, wie viel Abfragezeit der Filter kostet und wie groß die betroffenen Cache-Definitionen sind. Er greift ausschließlich lesend auf die Caches zu und zeigt nur aggregierte Werte.';
$string['cachereportitems'] = 'Einträge';
$string['cachereportlargestinstance'] = 'Größte Buchungsinstanz (Optionen)';
$string['cachereportlogfilter'] = 'Filter-Cache-Log der Wunderbyte-Tabelle';
$string['cachereportlogfilterdisabled'] = 'Das Filter-Cache-Log von local_wunderbyte_table ist deaktiviert; aktivieren Sie es vorübergehend, um Trefferzahlen zu erfassen.';
$string['cachereportlogfiltersettinglink'] = 'Einstellungen der Wunderbyte-Tabelle öffnen (logfiltercaches)';
$string['cachereportmarkervalue'] = 'Markierungswert des SQL-Filters';
$string['cachereportmeansize'] = 'Durchschnittliche Eintragsgröße';
$string['cachereportnotsupported'] = 'Von diesem Store nicht unterstützt';
$string['cachereportoptioncount'] = 'Optionen';
$string['cachereportpendingpurgetasks'] = 'Ausstehende Purge-Tasks für datierte Caches';
$string['cachereportquerytimefiltered'] = 'Options-Zählabfrage MIT Filter (ms)';
$string['cachereportquerytimeplain'] = 'Options-Zählabfrage ohne Filter (ms)';
$string['cachereportreferencedvalues'] = 'Referenzierte Werte';
$string['cachereportsampleinterpretation'] = 'Ein Wert nahe der Stichprobengröße bedeutet, dass jede Person eigene Cache-Einträge erzeugt (der Problemfall); ein kleiner Wert bedeutet, dass sich die Benutzer:innen Einträge je Sichtbarkeitsklasse teilen.';
$string['cachereportsamplesize'] = 'Stichprobengröße (kürzlich aktive Benutzer:innen)';
$string['cachereportsectionconfig'] = 'Konfiguration';
$string['cachereportsectionfindings'] = 'Status und Empfehlungen';
$string['cachereportsectionsample'] = 'Gemeinsame Nutzung der Cache-Keys';
$string['cachereportsectionsnapshots'] = 'Verlauf (tägliche Snapshots)';
$string['cachereportsectionstores'] = 'Nutzung der Cache-Stores';
$string['cachereportsectiontiming'] = 'Abfragezeiten';
$string['cachereportsnapshotsempty'] = 'Noch keine Snapshots erfasst. Der tägliche geplante Task sammelt sie automatisch.';
$string['cachereportstatuscritical'] = 'Kritisch';
$string['cachereportstatusok'] = 'OK';
$string['cachereportstatuswarning'] = 'Warnung';
$string['cachereporttopclasses'] = 'Größte Key-Klassen (Benutzer:innen pro Key)';
$string['cachereporttotalsize'] = 'Gesamtgröße';
$string['cachereportusedconditions'] = 'Verwendete Bedingungen mit SQL-Filter';
$string['cachesettings'] = 'Cache Einstellungen';
$string['cachesettings_desc'] = 'Diese Änderungen haben massive Auswirkungen auf die Performance. Bitte ändern Sie hier nur etwas, wenn Sie genau wissen, was Sie tun.';
$string['cacheturnoffforbookinganswers'] = 'Caching der Antworten (der Buchungen durch Nutzer:innen) abschalten';
$string['cacheturnoffforbookinganswers_desc'] = 'Die Last auf die Datenbank wird durch diese Einstellung massiv erhöht. Bei schweren Problemen mit der Cache Kofiguration kann diese Einstellung dennoch vorteilhaft sein.';
$string['cacheturnoffforbookingsettings'] = 'Caching der Einstellungen der Buchungsoptionen abschalten';
$string['cacheturnoffforbookingsettings_desc'] = 'Die Last auf die Datenbank wird durch diese Einstellung massiv erhöht. Bei schweren Problemen mit der Cache Kofiguration kann diese Einstellung dennoch vorteilhaft sein.';
$string['caladdascourseevent'] = 'Zum Kalender hinzufügen (nur für Teilnehmer:innen des Moodle-Kurses sichtbar)';
$string['caladdassiteevent'] = 'Als Website-Termin hinzufügen (für alle Nutzer:innen der Website sichtbar)';
$string['calcustomdescriptions'] = 'Benutzerdefinierte Beschreibungen für den Kalender <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['caldonotadd'] = 'Nicht zum Kalender hinzufügen';
$string['caleventdescriptionfield'] = 'Benutzerdefiniertes Feld für die Beschreibung des Kalendereintrags';
$string['caleventdescriptionfielddesc'] = 'Wählen Sie ein benutzerdefiniertes Feld aus, das für die Beschreibung in den Kalendereinträgen verwendet wird.<br>
Sie können Platzhalter wie {title} oder {description} im Standardwert des benutzerdefinierten Feldes (oder als individuelle Werte auf Buchungsoptionsebene) verwenden.<br>
<span class="text-danger"><b>Achtung:</b> Stellen Sie sicher, dass Sie einen guten <b>Standardwert</b> für dieses benutzerdefinierte Feld setzen <b>BEVOR</b> Sie neue Optionen bearbeiten oder erstellen.</span>';
$string['caleventtype'] = 'Kalenderereignis ist sichtbar für';
$string['callbackfunctionnotapplied'] = 'Callback Funktion konnte nicht angewandt werden.';
$string['callbackfunctionnotdefined'] = 'Callback Funktion nicht definiert.';
$string['campaignblockbooking'] = 'Bestimmte Buchungen blockieren';
$string['campaigncustomfield'] = 'Preis oder Buchungslimit anpassen';
$string['campaigndescriptioncpvalue'] = 'Benutzerdefiniertes User Profilfeld "{$a->cpfield}" {$a->cpoperator} "{$a->cpvalue}"';
$string['campaigndescriptionfieldvalue'] = 'Benutzerdefiniertes Buchungsoptionsfeld "{$a->bofieldname}" {$a->campaignfieldnameoperator} "{$a->fieldvalue}"';
$string['campaignend'] = 'Ende der Kampagne';
$string['campaignend_help'] = 'Wann soll die Kampagne enden?';
$string['campaignfieldname'] = 'Buchungsoptionsfeld';
$string['campaignfieldname_help'] = 'Wählen Sie das benutzerdefinierte Buchungsoptionsfeld aus, dessen Wert verglichen werden soll.';
$string['campaignfieldvalue'] = 'Wert';
$string['campaignfieldvalue_help'] = 'Wählen Sie den Wert des Feldes aus. Die Kampagne trifft auf alle Buchungsoptionen zu, die beim ausgewählten Feld diesen Wert eingetragen haben.';
$string['campaignname'] = 'Eigener Name der Kampagne';
$string['campaignname_help'] = 'Geben Sie einen beliebigen Namen für die Kampagne an - z.B. "Weihnachtsaktion 2023" oder "Oster-Rabatt 2023".';
$string['campaignstart'] = 'Beginn der Kampagne';
$string['campaignstart_help'] = 'Wann soll die Kampagne starten?';
$string['campaigntype'] = 'Kampagnentyp';
$string['cancancelbookabsolute'] = 'Stornodatum mit fixem Datum setzen';
$string['cancancelbookallow'] = 'Teilnehmer:innen dürfen Buchungen selbst stornieren';
$string['cancancelbookallow_help'] = 'Wenn aktiviert, können Teilnehmer:innen ihre Buchung selbst stornieren, im Rahmen der Stornobedingungen unten.

Slot-Buchungsoptionen: Um einzelne Slots zu stornieren (nicht nur die ganze Buchung), muss in der Buchungsoption auch „Umbuchen erlauben“ aktiviert sein.';
$string['cancancelbookdays'] = 'Nutzer:innen können nur bis n Tage vor Kursstart stornieren. Negative Werte meinen n Tage NACH Kursstart.';
$string['cancancelbookdays:bookingclosingtime'] = 'Nutzer:innen können nur bis n Tage vor <b>Anmeldeschluss (Buchungsende)</b> stornieren. Negative Werte meinen n Tage NACH Anmeldeschluss.';
$string['cancancelbookdays:bookingopeningtime'] = 'Nutzer:innen können nur bis n Tage vor <b>Anmeldebeginn (Buchungsbeginn)</b> stornieren. Negative Werte meinen n Tage NACH Anmeldebeginn.';
$string['cancancelbookdays:coursestarttime'] = 'Nutzer:innen können nur bis n Tage vor <b>Kursbeginn (Start der Buchungoption)</b> stornieren. Negative Werte meinen n Tage NACH Anmeldebeginn.';
$string['cancancelbookdays:semesterstart'] = 'Nutzer:innen können nur bis n Tage vor <b>Semesterbeginn</b> stornieren. Negative Werte meinen n Tage NACH Semesterbeginn.';
$string['cancancelbookdaysno'] = 'Kein Limit';
$string['cancancelbookrelative'] = 'Stornodatum <b>relativ zu {$a}</b> setzen';
$string['cancancelbookrelativedesc'] = 'Stornodatum relativ zu einem einstellbarem Termin setzen';
$string['cancancelbooksetting'] = 'Stornobedingungen definieren';
$string['cancancelbooksetting_help'] = 'Diese Einstellungen können durch die Einstellugnen in den einzelnen Buchungsoptionen überschrieben werden.';
$string['cancancelbookunlimited'] = 'Stornieren ohne Limit möglich.';
$string['cancel'] = 'Abbrechen';
$string['cancelallusers'] = 'Alle gebuchten Teilnehmer:innen stornieren';
$string['cancelbooking'] = 'Buchung stornieren';
$string['canceldateabsolute'] = 'Datum, bis zu dem storniert werden kann';
$string['canceldependenton'] = 'Stornierungsfristen abhängig von';
$string['canceldependenton_desc'] = 'Wählen Sie aus, auf welches Datumsfeld sich die Einstellung
"Nutzer:innen können nur bis n Tage vor Kursstart stornieren. Negative Werte meinen n Tage NACH Kursstart."
beziehen soll.<br>Dadurch wird auch die <i>Serviceperiode</i> von Kursen im Warenkorb entsprechend festgelegt
(wenn Shopping Cart installiert ist). Dies betrifft auch die Ratenzahlung. Entfernen Sie das ausgewählte Semester, wenn Sie Kursstart anstelle von Semesterstart nutzen möchten.';
$string['cancelical'] = 'Termin(e) absagen';
$string['cancellation'] = 'Stornierung';
$string['cancellationsettings'] = 'Stornierungseinstellungen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['cancelmyself'] = 'Wieder abmelden';
$string['canceloption'] = "Storniere Buchungsoption";
$string['canceloption_desc'] = "Stornieren einer Buchungsoption bedeutet, dass die Option nicht mehr buchbar ist, aber weiterhin als storniert in der Liste angezeigt wird.";
$string['cancelreason'] = "Grund für die Stornierung dieser Buchungsoption";
$string['cancelsign'] = '<i class="fa fa-ban" aria-hidden="true"></i>';
$string['cancelthisbookingoption'] = "Storniere diese Buchungsoption";
$string['canceluntil'] = 'Stornieren nur bis zu bestimmtem Zeitpunkt erlauben';
$string['canceluntilapplytopurchases'] = 'Auch auf bestehende Käufe anwenden';
$string['canceluntilapplytopurchases_help'] = 'Wer diese Buchungsoption über den Warenkorb gekauft hat, behält die Stornofrist, die beim Kauf gegolten hat. Mit dieser Checkbox wird die Stornofrist, die nach dem Speichern gilt, auch auf diese bestehenden Käufe übertragen. Fristen werden nur verlängert: Ein Kauf, der bereits eine spätere oder gar keine Frist hat, behält diese. Jeder geänderte Kauf wird protokolliert. Die Checkbox gilt nur für dieses eine Speichern und steht nur Personen mit Kassier-Recht im Warenkorb zur Verfügung.';
$string['canceluntilapplytopurchasesconfirm'] = 'Wollen Sie die Stornofrist wirklich für alle ändern, die diese Buchungsoption bereits gebucht haben?<br><br>Betroffene Käufe: bis zu {$a}. Ihre Frist wird auf die Stornofrist verlängert, die nach dem Speichern für diese Buchungsoption gilt. Dabei werden auch Fristen ersetzt, die für einzelne Käufe gesetzt wurden. Käufe, die bereits eine spätere Frist haben, bleiben unverändert. Die Änderung wird protokolliert und kann nur für jeden Kauf einzeln rückgängig gemacht werden.';
$string['canceluntilapplytopurchasesconfirmbutton'] = 'Speichern und Fristen verlängern';
$string['canceluntilapplytopurchasesconfirmtitle'] = 'Stornofrist bestehender Käufe verlängern?';
$string['canceluntilapplytopurchasesdone'] = 'Die Stornofrist von {$a->count} bestehenden Käufen wurde verlängert auf: {$a->date}.';
$string['canceluntilapplytopurchasesnodeadline'] = 'keine Frist';
$string['canceluntilapplytopurchasesnone'] = 'Es wurde kein bestehender Kauf geändert: Keiner hat eine Stornofrist, die früher endet als die jetzt gültige ({$a->date}).';
$string['canceluntilapplytopurchasesnopermission'] = 'Nur Personen mit Kassier-Recht im Warenkorb können die Stornofrist bestehender Käufe ändern.';
$string['canceluntilapplytopurchasesnotconfirmed'] = 'Die Änderung der Stornofrist bestehender Käufe wurde nicht bestätigt. Speichern Sie erneut und bestätigen Sie den Dialog, oder entfernen Sie das Häkchen.';
$string['cannotremovesubscriber'] = 'Um die Buchung zu stornieren, muss zuvor der Aktivitätsabschluss entfernt werden. Die Buchung wurde nicht storniert';
$string['cardoptionviewcustomfields'] = 'Benutzerdefinierte Felder in der Karte in der Detailseite anzeigen';
$string['cardoptionviewcustomfieldsdesc'] = 'Wählen Sie die benutzerdefinierten Buchungsoptionsfelder aus, die in der Karte auf der Detailseite von Buchungsoptionen angezeigt werden sollen. Um die Reihenfolge der benutzerdefinierten Felder zu ändern, können Sie einfach die Reihenfolge der benutzerdefinierten Felder <a href="/mod/booking/customfield.php" target="_blank">hier</a> ändern.';
$string['categories'] = 'Kategorien';
$string['category'] = 'Kategorie';
$string['categoryheader'] = '[VERALTET] Kategorie';
$string['categoryname'] = 'Kategoriename';
$string['cdo:bookingclosingtime'] = 'Anmeldeschluss (bookingclosingtime)';
$string['cdo:bookingopeningtime'] = 'Buchungsbeginn (bookingopeningtime)';
$string['cdo:buttoncolor:danger'] = 'Danger (Rot)';
$string['cdo:buttoncolor:primary'] = 'Primary (Blau)';
$string['cdo:buttoncolor:secondary'] = 'Secondary (Grau)';
$string['cdo:buttoncolor:success'] = 'Success (Grün)';
$string['cdo:buttoncolor:warning'] = 'Warning (Gelb)';
$string['cdo:coursestarttime'] = 'Beginn der Buchungsoption (coursestarttime)';
$string['cdo:semesterstart'] = 'Semesterstart';
$string['certificate'] = 'Zertifikat';
$string['certificateaction'] = 'Aktion';
$string['certificateaction_none'] = 'Keine Aktion (nur als Baustein einer Kombination verwenden)';
$string['certificatebookingnotes'] = 'Anmerkung zur Buchung';
$string['certificatecode'] = 'Zertifikatscode';
$string['certificatecolheader'] = 'Aktuellstes Zertifikat';
$string['certificatecondition'] = 'Bedingung';
$string['certificateconditionbadgealsobuildingblock'] = 'Auch als Baustein verwendet';
$string['certificateconditionbadgebuildingblock'] = 'Baustein';
$string['certificateconditionbadgecombination'] = 'Kombination';
$string['certificateconditionbuildingblocks'] = 'Bausteine';
$string['certificateconditioncontextmismatch'] = 'Verweist auf eine Bedingung eines anderen Kontexts';
$string['certificateconditionisactive'] = 'Bedingung ist aktiv und wird angewandt';
$string['certificateconditionisnotactive'] = 'Bedingung ist inaktiv';
$string['certificateconditionname'] = 'Name der Bedingung';
$string['certificateconditions'] = 'Zertifikatsbedingungen';
$string['certificateconditionsettings'] = 'Einstellungen für Zertifikatsbedingungen';
$string['certificateconditionsettingsdesc'] = 'Einstellungen, die für die <a href="{$a}">Funktion Zertifikatsbedingungen</a> gelten.';
$string['certificateconditionsnootherfound'] = 'Keine Zertifikatsbedingungen in anderen Kontexten gefunden.';
$string['certificateconditionsoptionheading'] = 'Zertifikatsbedingungen für diese Buchungsoption';
$string['certificateconditionsoptionlink'] = 'Zertifikatsbedingungen öffnen';
$string['certificateconditionsoptionnone'] = 'Diese Buchungsoption wird derzeit von keiner Zertifikatsbedingung referenziert.';
$string['certificateconditionsothercontextheading'] = 'Zertifikatsbedingungen in anderen Kontexten';
$string['certificateconditionswithbadge'] = 'Zertifikatsbedingungen <span class="badge bg-success text-light"><i class="fa fa-certificate" aria-hidden="true"></i> PRO</span>';
$string['certificateconditionunused'] = 'In keiner Kombination verwendet';
$string['certificateconditionusedin'] = 'Verwendet in';
$string['certificateexpirationdate'] = 'Ablaufdatum';
$string['certificatefilter'] = 'Filter';
$string['certificatefilternorestriction'] = 'Keine Einschränkung';
$string['certificateheader'] = 'Moodle Zertifikat';
$string['certificateissued'] = 'Zertifikat ausgestellt';
$string['certificateissuedate'] = 'Ausstelldatum';
$string['certificateissueddesc'] = 'Nutzer:in mit ID {$a->userid} hat Zertifikat (ID {$a->objectid}) an Nutzer:in mit ID {$a->relateduserid} ausgestellt.';
$string['certificatemanualtrigger'] = 'Zertifikate nur manuell auslösen';
$string['certificatemanualtrigger_desc'] = 'Wenn diese Einstellung aktiviert ist, werden Zertifikate nicht automatisch erstellt und können nur manuell ausgelöst werden.';
$string['certificatemodalheader'] = 'Zertifikate von {$a}';
$string['certificatenotactive'] = 'Zertifikat nicht aktiviert';
$string['certificatenotapplyforusers'] = 'Es wurden keine Zertifkate erstellt.';
$string['certificateon'] = 'Zertifikatserstellung aktivieren <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['certificateon_desc'] = 'Aktivieren Sie diese Einstellung, wenn sie Zertifikate für den Abschluss von Buchungsoptionen ausstellen möchten.';
$string['certificateoptions'] = 'Zertifikatsoptionen';
$string['certificateoptions_desc'] = 'Wählen Sie aus, welche Zertifikatsfunktion verwendet werden soll.';
$string['certificaterequiredoptionsmode'] = 'Nur eine der ausgewählten Optionen muss abgeschlossen werden';
$string['certificaterequiredoptionsmode_help'] = 'Wenn diese Checkbox aktiviert ist, muss nur EINE der ausgewählten Optionen abgeschlossen werden, damit das Zertifikat ausgestellt wird. Wenn nicht aktiviert (Standard), müssen ALLE ausgewählten Optionen abgeschlossen werden.';
$string['certificaterequiresall'] = 'Alle ausgewählten Optionen müssen abgeschlossen werden';
$string['certificaterequiresone'] = 'Aktivieren Sie diese Option, wenn nur eine Option abgeschlossen werden muss';
$string['certificaterequiresotheroptions'] = 'Zertifikat nur bei zusätzlichem Abschluss folgender Optionen ausstellen:';
$string['certificaterequiresotheroptions_help'] = 'Wählen Sie hier zusätzliche Buchungsoptionen aus, die Nutzer:innen abschließen müssen, um das Zertifikat zu erhalten. Wenn keine Buchungsoption ausgewählt ist, wird das Zertifikat ausgestellt, sobald die Buchungsoption abgeschlossen ist.';
$string['certificatesissued'] = 'Ausgestellte Zertifikate';
$string['certificatestartdate'] = 'Buchungsdatum';
$string['certificatestriggered'] = 'Zeritifikaterstellung durchgeführt';
$string['certificateurl'] = 'Zeritifikat URL';
$string['certificatewithexpiration'] = 'Ablaufdatum: {$a}';
$string['certificatewithoutexpiration'] = 'Kein Ablaufdatum.';
$string['cfcostcenter'] = "Benutzerdefiniertes Buchungsoptionsfeld für die Kostenstelle";
$string['cfcostcenter_desc'] = "Wenn Sie Kostenstellen verwenden, müssen Sie hier angeben,
in welchem benutzerdefinierten Buchungsoptionsfeld diese gespeichert werden.";
$string['cfgsignin'] = 'Einstellungen für die Unterschriftenliste';
$string['cfgsignin_desc'] = 'Konfiguration der Unterschriftenliste';
$string['changedescriptionfield'] = 'Anstelle Beschreibung der Buchungsoption ein benutzerdefiniertes Buchungsoptionsfeld anzeigen';
$string['changedescriptionfield_desc'] = 'Zeigt anstelle der Beschreibung der Buchungsoption den Inhalt des ausgewählten benutzerdefinierten Buchungsoptionsfeld der Buchungsoption an. Wenn kein Feld ausgewählt ist, wird die Beschreibung der Buchungsoption angezeigt.';
$string['changeinfoadded'] = ' wurde hinzugefügt:';
$string['changeinfocfadded'] = 'Ein Feld wurde hinzugefügt:';
$string['changeinfocfchanged'] = 'Ein Feld hat sich geändert:';
$string['changeinfocfdeleted'] = 'Ein Feld wurde gelöscht:';
$string['changeinfochanged'] = '{$a} hat/haben sich geändert';
$string['changeinfodeleted'] = ' wurde gelöscht:';
$string['changeinfosessionadded'] = 'Ein Termin wurde hinzugefügt:';
$string['changeinfosessiondeleted'] = 'Ein Termin wurde gelöscht:';
$string['changenew'] = '[NEU] ';
$string['changeold'] = '[GELÖSCHT] ';
$string['changepresencestatus'] = 'Anwesenheitsstatus ändern';
$string['changes'] = "Änderungen";
$string['changesemester'] = 'Termine neu erstellen';
$string['changesemester:warning'] = '<strong>Achtung:</strong> Durch Klicken auf "Änderungen speichern" werden alle bisherigen Termine in <strong>{$a}</strong> gelöscht und durch die Termine
im ausgewählten Semester ersetzt.';
$string['changesemesteradhoctaskstarted'] = 'Erfolg. Sobald CRON das nächste Mal läuft, werden die Termine für diese Buchungsinstanz neu erstellt. Dies kann einige Minuten dauern.';
$string['changesinentity'] = '{$a->name} (ID: {$a->id})';
$string['changesinexpirydateabsolute'] = 'Zertifikat: ein absoluter Wert des Ablaufdatums';
$string['changesinexpirydaterelative'] = 'Zertifikat: ein relativer Wert des Ablaufdatums';
$string['changesinexpirydatetype'] = 'Zertifikat: die Art des Ablaufdatums';
$string['changesplaceholdertext'] = 'Fügt eine Zusammenfassung der an der Buchungsoption vorgenommenen Änderungen ein (nur verfügbar für Regeln, die auf das Ereignis "Buchungsoption aktualisiert" reagieren).';
$string['changetemplate'] = 'Template wechseln';
$string['checkbox'] = "Checkbox";
$string['checkdelimiter'] = 'Überprüfen Sie die Spaltennamen durch das angegebene Zeichen getrennt sind.';
$string['checkdelimiteroremptycontent'] = 'Überprüfen Sie ob Daten vorhanden und durch das angegebene Zeichen getrennt sind.';
$string['checkedanswersdeleted'] = 'Die ausgewählten Buchungen wurden gelöscht.';
$string['checklistdaten'] = 'Daten';
$string['checklistdownload'] = 'Checkliste herunterladen';
$string['checklistfirstcourseday'] = 'Erster Kurstag:';
$string['checklisthtml'] = 'HTML-Vorlage für Checkliste';
$string['checklisthtmldescription'] = 'Sie können die folgenden Platzhalter in Ihrer Vorlage verwenden:<br>
<b>Allgemeine Platzhalter:</b><br>
[[booking_id]], [[booking_text]], [[max_answers]], [[institution]], [[location]], [[coursestarttime]], [[courseendtime]], [[description]], [[address]], [[teachers]], [[titleprefix]], [[dayofweektime]], [[annotation]], [[courseid]], [[course_url]], [[option_times]], [[contact]], [[dates]]<br>
Diese Platzhalter werden durch die entsprechenden Daten aus der Buchungsoption ersetzt. Verwenden Sie nur grundlegendes HTML, da die CSS-Fähigkeiten von TCPDF begrenzt sind. Für eine einfache Listenstruktur können Sie Tags wie <code>&lt;ul&gt;</code> und <code>&lt;li&gt;</code> verwenden, um Ihre Inhalte zu strukturieren. Stellen Sie sicher, dass URLs, Daten und andere dynamische Inhalte korrekt formatiert sind, um die Lesbarkeit zu gewährleisten.';
$string['checklistpreparation'] = 'Vorbereitung';
$string['checklistraum'] = 'Raum';
$string['checklistreferentin'] = 'Referent/in';
$string['checklistseminarabschluss'] = 'Seminarabschluss';
$string['checklisttwoweeksprior'] = '2 Wochen vor Seminarbeginn';
$string['checkoutidentifier'] = "Bestellnummer";
$string['choose...'] = 'Auswählen...';
$string['choosedifferentvalue'] = 'Wählen Sie einen anderen Wert als im oberen Feld';
$string['choosepdftitle'] = 'Wählen Sie einen Titel für die Unterschriftenliste';
$string['chooseperiod'] = 'Zeitraum auswählen';
$string['chooseperiod_help'] = 'Wählen Sie den Zeitraum innerhalb dessen die Terminserie erstellt werden soll.';
$string['choosesemester'] = "Semester auswählen";
$string['choosesemester_help'] = "Wählen Sie das Semester aus, für das der oder die Feiertag(e) erstellt werden sollen.";
$string['choosesession'] = 'Termin (Session) auswählen...';
$string['choosetags'] = 'Wähle Tags';
$string['choosetags_desc'] = 'Kurse, die mit diesen Tags markiert sind, können als Vorlagen verwendet werden. Wird eine Buchungsoption mit so einer Vorlage verknüpft, wird beim ersten Speichern automatisch eine Kopie des Vorlagen-Kurses erstellt.';
$string['chooseusers'] = 'Nutzer:innen auswählen';
$string['circumventavailabilityconditions'] = 'Einschränkungen umgehen';
$string['circumventavailabilityconditions_desc'] = 'Wenn diese Einstellung gesetzt ist, können Einschränkungen von Buchungsoptionen, die das Benutzerprofilfeld betreffen, umgangen werden.
    Wenn Nutzer:innen die "optionview.php" Seite einmalig mit den richtigen Parametern aufrufen, kann die Buchungsoption trotz dieser Einschränkungen für sie buchbar werden.
    Parameter sind <b>cvfield=userfeldkurzname_Gewuenschterwert</b> und optional <b>cvpwd=passwort</b>.
    Die Umgehung der Einschränkung ist buchungsinstanzspezifisch und gilt nur für jene Instanz, bei der als letztes die optionview mit dem "cvfield" aufgerufen wurde.';
$string['circumventpassword'] = 'Passwort um die Einschränkung zu umgehen. Leer bedeutet, kein Passwort nötig.';
$string['classicview'] = 'Klassische Ansicht';
$string['cli:backfillusercalendarevents:alreadyqueued'] = 'Das Nachtragen der persönlichen Kalendereinträge ist bereits eingeplant oder läuft. Nichts zu tun.';
$string['cli:backfillusercalendarevents:help'] = 'Erstellt die persönlichen Kalendereinträge, die für zukünftige Termine gebuchter Teilnehmer:innen fehlen (siehe Einstellung "Keine Einträge im persönlichen Kalender erstellen").

Optionen:
  --run       Task-Kette in diesem Prozess bis zum Ende ausführen (Standard: nur einplanen, Cron erledigt die Arbeit).
  --dry-run   Anzahl der fehlenden Einträge je Buchungsoption ausgeben, nichts schreiben.
  -h, --help  Diese Hilfe ausgeben.';
$string['cli:backfillusercalendarevents:queued'] = 'Das Nachtragen der persönlichen Kalendereinträge wurde als Adhoc-Task eingeplant.';
$string['cli:backfillusercalendarevents:settingison'] = 'Die Einstellung "Keine Einträge im persönlichen Kalender erstellen" ist aktiv. Bitte zuerst deaktivieren, sonst würden die Einträge gleich wieder fehlen.';
$string['close'] = 'Schließen';
$string['closed'] = 'Buchung beendet';
$string['cohort'] = 'Globale Gruppe';
$string['cohorts'] = 'Globale Gruppe(n)';
$string['collapsedescriptionmaxlength'] = 'Beschreibungen einklappen (Zeichenanzahl)';
$string['collapsedescriptionmaxlength_desc'] = 'Geben Sie die maximale Anzahl an Zeichen, die eine Beschreibung haben darf, ein.
Beschreibungen, die länger sind werden eingeklappt.';
$string['collapsedescriptionoff'] = 'Beschreibungen nicht einklappen';
$string['collapseshowsettings'] = "Klappe Terminanzeige bei mehr als x Terminen zu.";
$string['collapseshowsettings_desc'] = "Um auf der Überblicksseite nicht zu viele Termine auf einmal anzuzeigen, kann hier ein Limit definiert werden, ab dem die Anzeige standardmäßig eingeklappt ist.";
$string['comments'] = 'Kommentare';
$string['competencies'] = 'Kompetenzen';
$string['competenciesheader'] = ' <i class="fa fa-line-chart" aria-hidden="true"></i>&nbsp;Kompetenzen';
$string['competencychoose'] = 'Wählen Sie Kompetenzen dieser Buchungsoption';
$string['competencynonefound'] = 'Bisher keine Kompetenzen angelegt';
$string['completed'] = 'Abgeschlossen';
$string['completedcomments'] = 'Nur diejenigen, die Aktivität abgeschlossen haben';
$string['completeddate'] = 'Abschlussdatum';
$string['completeddatecertificate'] = 'Abschlussdatum';
$string['completedratings'] = 'Nur diejenigen, die Aktivität abgeschlossen haben';
$string['completionchanged'] = 'Abschlussänderung';
$string['completionchangedhistory'] = 'Der Abschluss wurde von "{$a->completionold}" zu "{$a->completionnew}" geändert';
$string['completionmodule'] = 'Aktiviere Massenlöschung von getätigten Buchungen basierend auf den Aktivitätsabschluss einer Kursaktivität';
$string['completionmodule_help'] = 'Button zum Löschen aller Buchungen anzeigen, wenn eine andere Kursaktivität abgeschlossen wurde. Die Buchungen von Nutzer:innen werden mit einem Klick auf einen Button auf der Berichtsseite gelöscht! Nur Aktivitäten mit aktiviertem Abschluss können aus der Liste ausgewählt werden.';
$string['completionoptioncompletedcminfo'] = 'In mind. {$a} Buchungsoptionen auf "Abgeschlossen" gesetzt werden (von Trainer:in, Kursersteller:in oder Manager:in).';
$string['condition:cohort'] = 'Globale Gruppe';
$string['condition:profilefieldcurrentuser'] = 'Aktuelle:r Benutzer:in';
$string['condition:supervisor'] = 'Vorgesetzter ist aktueller Benutzer';
$string['condition:withinpastxyears'] = 'Liegt innerhalb der letzten X Jahre';
$string['condition_bookingoption'] = 'Buchungsoption';
$string['condition_bookingoption_optionid'] = 'ID der Buchungsoption';
$string['condition_bookingoption_requiredcount'] = 'Anzahl erforderlicher abgeschlossener Optionen';
$string['condition_combination'] = 'Kombination von Bedingungen (UND / ODER)';
$string['condition_combination_and'] = 'UND';
$string['condition_combination_conditionids'] = 'Bedingungen';
$string['condition_combination_group'] = 'Gruppe {$a}';
$string['condition_combination_groupnotused'] = 'Nicht verwendet';
$string['condition_combination_groupoperator'] = 'Bedingungen dieser Gruppe verknüpfen mit';
$string['condition_combination_hint'] = 'Wählen Sie gespeicherte Bedingungen als Bausteine aus. Es können nur Bedingungen desselben Kontexts verwendet werden: globale Bedingungen für eine globale Kombination, die Bedingungen dieser Buchungsinstanz für eine Kombination der Instanz. Bedingungen, die nur als Baustein dienen, können mit der Aktion "Keine Aktion" gespeichert werden. Innerhalb einer Gruppe werden die Bedingungen mit dem Operator der Gruppe verknüpft, die Gruppen mit dem oben gewählten Operator. Eine Kombination kann nicht Baustein einer anderen Kombination sein.';
$string['condition_combination_noleaves'] = 'In diesem Kontext gibt es keine Bedingungen, die als Bausteine verwendet werden könnten. Legen Sie diese zuerst hier an (z.B. mit der Aktion "Keine Aktion") und richten Sie dann die Kombination ein.';
$string['condition_combination_operator'] = 'Gruppen verknüpfen mit';
$string['condition_combination_or'] = 'ODER';
$string['condition_combination_strictorder'] = 'Gruppen müssen in der Reihenfolge abgeschlossen werden';
$string['condition_combination_strictorder_help'] = 'Wenn aktiviert, müssen die Gruppen nacheinander abgeschlossen werden: Eine abgeschlossene Buchungsoption zählt für eine Gruppe nur, wenn sie zu dem Zeitpunkt, an dem die vorherige Gruppe vollständig war, oder später abgeschlossen wurde. Frühere Abschlüsse zählen für spätere Gruppen nicht. Innerhalb einer Gruppe spielt die Reihenfolge keine Rolle. Wird eine Option erneut abgeschlossen (nachdem sie auf nicht abgeschlossen gesetzt wurde), gilt der aktuelle Zeitpunkt. Nur verfügbar, wenn die Gruppen mit UND verknüpft sind.';
$string['condition_combination_strictordershort'] = 'in Reihenfolge';
$string['condition_combination_uniqueleaves'] = 'Jeder Baustein zählt nur einmal';
$string['condition_combination_uniqueleaves_help'] = 'Wenn aktiviert, wird eine Bedingung, die bereits für eine erfüllte Gruppe gezählt wurde, in allen späteren Gruppen dieser Kombination übersprungen. Verwenden Sie die Einstellung, wenn die Bausteine für Kurse mit mehreren Terminen stehen (eine Bedingung pro Kurs mit allen seinen Terminen) und "ein weiterer" einen anderen Kurs bedeuten muss. Anders als bei "Jede abgeschlossene Buchungsoption zählt nur einmal", das pro Buchungsoption wirkt, zählt ein weiterer Termin desselben Kurses nicht noch einmal.';
$string['condition_combination_uniqueleavesshort'] = 'jeder Baustein zählt einmal';
$string['condition_combination_uniqueoptions'] = 'Jede abgeschlossene Buchungsoption zählt nur einmal';
$string['condition_combination_uniqueoptions_help'] = 'Wenn aktiviert, kann eine Buchungsoption, die bereits für eine Bedingung gezählt wurde, nicht noch einmal für eine andere Bedingung dieser Kombination gezählt werden. Beispiel: "1 Option der Instanz A" in Gruppe 1 und "1 Option der Instanz A" in Gruppe 2 erfordern dann zwei verschiedene abgeschlossene Optionen der Instanz A.';
$string['condition_combination_uniqueoptionsshort'] = 'jede Option zählt einmal';
$string['condition_description_bookingoption'] = '{$a->required} von {$a->total} ausgewählten Buchungsoptionen';
$string['condition_description_instance'] = '{$a->required} Option(en) der Buchungsinstanz "{$a->name}"';
$string['condition_description_taggedoptions'] = '{$a->required} von {$a->total} Buchungsoptionen mit Tag';
$string['condition_instance'] = 'Optionen der Buchungsinstanz';
$string['condition_instance_bookingid'] = 'Buchungsinstanz';
$string['condition_instance_requiredcount'] = 'Anzahl erforderlicher abgeschlossener Optionen';
$string['condition_taggedoptions'] = 'Optionen mit Tags';
$string['condition_taggedoptions_requiredcount'] = 'Anzahl erforderlicher abgeschlossener Optionen';
$string['conditionselectbookingmanager'] = 'Verwalter:in der Buchungen wählen.';
$string['conditionselectbookingmanager_desc'] = 'Verwalter:in der Buchungen wird in den Einstellungen der Buchungs Modul Instanz ausgewählt';
$string['conditionselectresponsiblecontactinbo_desc'] = 'Kontaktperson(en) der von der Regel betroffenen Buchungsoption wählen.';
$string['conditionselectstudentinbo_desc'] = 'Nutzer:innen der von der Regel betroffenen Buchungsoption wählen.';
$string['conditionselectstudentinboroles'] = 'Rolle wählen';
$string['conditionselectteacherinbo_desc'] = 'Trainer:innen der von der Regel betroffenen Buchungsoption wählen.';
$string['conditionselectuserfromevent_desc'] = 'Nutzer:in, die mit dem Ereignis in Verbindung steht wählen';
$string['conditionselectuserfromeventtype'] = 'Rolle wählen';
$string['conditionselectusershoppingcart_desc'] = "Nutzer:in mit Zahlungsverpflichtung ist ausgewählt";
$string['conditionselectusersuserids'] = "Wähle die gewünschten Nutzer:innen";
$string['conditionsfrozenwarning'] = '<div class="alert alert-warning" role="alert">Diese Bedingung kann nicht ausgewählt werden, da sie in den <a href="{$a}" target="_blank">Einstellungen eingefroren wurde</a>.</div>';
$string['conditionsoverwritingbillboard'] = 'Überschreiben von Nachrichten zur Buchbarkeit bzw. deren Blockierung ermöglichen';
$string['conditionsoverwritingbillboard_desc'] = 'In den Einstellungen der Buchungsinstanz kann ein Text eingegeben werden, der anstelle von anderen Nachrichten zur (Nicht-)Buchbarkeit angezeigt wird.';
$string['conditionssettings'] = 'Booking: Verfügbarkeitsbedingungen - Einstellungen';
$string['conditionssettings_desc'] = 'Konfigurieren Sie die Verfügbarkeitsbedingungen für Buchungsoptionen.';
$string['conditionssettingslinkdashboard'] = 'Verwenden Sie die <a href="{$a}" target="_blank">Tabelle der Verfügbarkeitsbedingungen</a>, um Skip/Freeze-Zustände und ggf. weitere Einstellungen für alle Bedingungen zu verwalten.';
$string['conditionsskippedwarning'] = '<div class="alert alert-warning" role="alert">Diese Bedingung kann nicht ausgewählt werden, da sie in den <a href="{$a}" target="_blank">Einstellungen deaktiviert (übersprungen) wurde</a>.</div>';
$string['conditiontextfield'] = 'Wert';
$string['conditionwarningatbottom'] = 'Warnung für eingefrorene Bedingung unterhalb der Felder anzeigen';
$string['conditionwarningatbottom_desc'] = 'Wenn aktiviert, wird die Warnung für eine eingefrorene oder übersprungene Verfügbarkeitsbedingung am unteren Ende der Bedingung (oberhalb der Trennlinie) angezeigt, anstatt oberhalb der Felder der Bedingung.';
$string['configurefields'] = 'Spalten und Felder anpassen';
$string['confirm:ersaverelationsforoptiondates'] = 'Einige Termine haben eine abweichende Entität. Ich bestätige, dass diese mit der Haupt-Entität überschrieben werden sollen.';
$string['confirmactivtyfrom'] = 'Aktivität der Benutzer:innen bestätigen ab';
$string['confirmationdeleted'] = 'Bestätigung gelöscht';
$string['confirmationmessagesettings'] = 'Buchungsbestätigungseinstellungen';
$string['confirmationmoredate'] = '+ 1 weiterer Termin';
$string['confirmationmoredates'] = '+ {$a} weitere Termine';
$string['confirmationnextsteps'] = 'Nächste Schritte';
$string['confirmationonnotification'] = 'Buchungen für benachrichtigte Personen erlauben';
$string['confirmationonnotificationnoopen'] = 'Benachrichtigungen haben keinen Einfluss auf Freigabebestätigung';
$string['confirmationonnotificationwarning'] = '<div class="alert alert-warning" role="alert">Achtung, damit diese Funktion funktioniert, müssen Sie eine entsprechende Regel konfigurieren.</div>';
$string['confirmationonnotificationyesforall'] = 'Ja, für alle benachrichtigten Benutzer:innen';
$string['confirmationonnotificationyesoneatatime'] = 'Ja, Bestätigung jeweils nur für eine/n Benutzer/in';
$string['confirmationreservedfor'] = 'Für {$a} reserviert';
$string['confirmationstepbooked'] = 'Gebucht';
$string['confirmationstepbookedafterpayment'] = 'Die Buchung ist abgeschlossen, sobald Sie bezahlt haben.';
$string['confirmationstepcancel'] = 'Stornierbar bis';
$string['confirmationstepconfirmation'] = 'Bestätigung';
$string['confirmationstepconfirmationdesc'] = 'Ihre Buchung wird vom Veranstalter bestätigt. Sie werden benachrichtigt.';
$string['confirmationstepmoveup'] = 'Ein Platz wird frei';
$string['confirmationstepmoveupdesc'] = 'Sie rücken automatisch nach.';
$string['confirmationstepnextdate'] = 'Nächster Termin';
$string['confirmationsteppay'] = 'Bezahlen';
$string['confirmationstepreserved'] = 'Platz reserviert';
$string['confirmationstepwaitinglist'] = 'Auf der Warteliste';
$string['confirmationstepwaitinglistdesc'] = 'Sie müssen nichts weiter tun.';
$string['confirmationticketheading'] = 'Ihr Eintrittsticket';
$string['confirmationtickethint'] = 'Zeigen Sie diesen QR-Code am Einlass vor. Das Ticket können Sie auch als PDF herunterladen.';
$string['confirmationticketqralt'] = 'QR-Code Ihres Eintrittstickets für {$a}';
$string['confirmbooking'] = 'Bestätigen der Buchung';
$string['confirmbookinganswer'] = 'Buchungsantwort bestätigen, wenn die Benachrichtigung für Benutzer:innen aktiviert ist.';
$string['confirmbookinglong'] = 'Wollen Sie diese Buchung wirklich bestätigen?';
$string['confirmbookingnotsaved'] = 'Die Bestätigung konnte nicht gespeichert werden. Die Buchung wartet weiterhin auf Bestätigung.';
$string['confirmbookingoffollowing'] = 'Bitte bestätigen Sie folgende Buchung';
$string['confirmbookingtitle'] = "Buchung bestätigen";
$string['confirmcanceloption'] = "Bestätige die Stornierung der Buchungsoption";
$string['confirmcanceloptiontitle'] = "Ändere den Status der Buchungsoption";
$string['confirmchangesemester'] = 'JA, ich möchte wirklich alle Termine der Buchungsinstanz <strong>{$a}</strong> löschen und neue erstellen.';
$string['confirmcustomformoverwrite'] = 'Mir ist bewusst, dass ich durch Speichern die vom/von der Benutzer:in eingegebenen Formularwerte überschreibe.';
$string['confirmcustomformoverwritequestion'] = 'Möchten Sie wirklich die Formularwerte der Benutzerin / des Benutzers überschreiben? Klicken Sie zur Bestätigung erneut auf "Speichern" oder brechen Sie ab.';
$string['confirmdeletebookingoption'] = 'Möchten Sie diese Buchungsmöglichkeit <b>{$a}</b> wirklich löschen?';
$string['confirmed'] = 'Bestätigt';
$string['confirmoptioncompletion'] = 'Abschluss bestätigen / aufheben';
$string['confirmoptioncompletionbody'] = 'Der Abschlussstatus der ausgewählten Buchungen wird umgeschaltet:
 Buchungen, die noch nicht abgeschlossen sind, werden als abgeschlossen markiert und umgekehrt.';
$string['confirmoptioncreation'] = 'Wollen Sie diese Buchungsoption splitten sodass aus jedem Einzeltermin eine eigene
 Buchungsoption erstellt wird?';
$string['confirmoptioncreationbookings'] = 'Diese Buchungsoption hat bereits Buchungen ({$a}, inklusive Warteliste und Reservierungen). Die Buchungen bleiben bei dieser Buchungsoption, die nur ihren ersten Termin behält. Die neuen Buchungsoptionen starten ohne Buchungen.';
$string['confirmoptioncreationinfo'] = 'Die Buchungsoption "{$a->title}" behält ihren ersten Termin ({$a->firstdate}). Für jeden der anderen {$a->count} Termine wird eine neue Buchungsoption erstellt, mit denselben Einstellungen und nur diesem einen Termin.';
$string['confirmpresence'] = 'Anwesenheit bestätigen';
$string['confirmrecurringoption'] = 'Diese Änderungen auch für alle abgeleiteten Buchungsoptionen anwenden?';
$string['confirmrecurringoptionapplychanges'] = 'Aktuelle Änderungen übernehmen';
$string['confirmrecurringoptionerror'] = 'Sie können mit jeder dieser Optionen fortfahren.';
$string['confirmrecurringoptionoverwrite'] = 'Alle Felder angleichen';
$string['confirmusers'] = 'Aktivität der Benutzer:innen bestätigen';
$string['confirmuserswith'] = 'Benutzer:innen bestätigen, die die Aktivität abgeschlossen oder einen Badge erhalten haben';
$string['connectedbooking'] = '[VERALTET] Vorgeschaltete Buchung';
$string['connectedbooking_help'] = 'Buchung von der Teilnehmer:innen übernommen werden. Es kann bestimmt werden wie viele Teilnehmer:innen übernommen werden.';
$string['connectedcoursefullname'] = 'Vollständiger Kursname';
$string['connectedcoursefullname_desc'] = 'Vorlage für den vollständigen Namen des verbundenen Moodle-Kurses. Leer lassen, um das bisherige Verhalten beizubehalten. Vollständige Kursnamen müssen nicht eindeutig sein.';
$string['connectedcourseidnumber'] = 'Kurs-ID';
$string['connectedcourseidnumber_desc'] = 'Vorlage für die Kurs-ID des verbundenen Moodle-Kurses. Leer lassen, um das bisherige Verhalten beizubehalten (keine Kurs-ID). Kurs-IDs müssen eindeutig sein: Wenn der erzeugte Wert bereits von einem anderen Kurs verwendet wird, bleibt die Kurs-ID leer.';
$string['connectedcoursenaming'] = 'Benennung der verbundenen Kurse <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['connectedcoursenaming_desc'] = 'Hier können Sie festlegen, wie die mit einer Buchungsoption verbundenen Moodle-Kurse benannt werden - sowohl bei der Neuanlage als auch beim Duplizieren.
Jedes Feld ist eine Vorlage, die Platzhalter enthalten kann, z.B. <code>{titlewithoutprefix}_{optionid}</code>.
Lassen Sie ein Feld leer, um für dieses Feld das bisherige Verhalten beizubehalten.
<br><br>
Die hier nützlichsten Platzhalter sind <code>{titlewithoutprefix}</code> (der Titel der Buchungsoption ohne Präfix), <code>{optionid}</code> (die ID der Buchungsoption) und <code>{instancename}</code> (der Name der Buchungsinstanz). Es können alle Platzhalter verwendet werden, die auch für E-Mail-Vorlagen zur Verfügung stehen.
<br><br>
<b>Hinweis:</b> Verwenden Sie hier nicht <code>{title}</code> oder <code>{bookingoptionname}</code>. Beide benötigen eine angemeldete Person und ergeben daher eine leere Zeichenkette, wenn ein Kurs im Hintergrund erstellt oder dupliziert wird, z.B. durch einen geplanten Task. Verwenden Sie stattdessen <code>{titlewithoutprefix}</code>.';
$string['connectedcourseshortname'] = 'Kurzer Kursname';
$string['connectedcourseshortname_desc'] = 'Vorlage für den kurzen Namen des verbundenen Moodle-Kurses. Leer lassen, um das bisherige Verhalten beizubehalten. Kurze Kursnamen müssen eindeutig sein: Mit <code>{optionid}</code> wird die Eindeutigkeit automatisch erreicht. Ist der erzeugte Wert bereits vergeben, wird eine Zahl angehängt.';
$string['connectedcoursestillduplicating'] = 'Der verbundene Moodle-Kurs wird noch kopiert. Der Task wird automatisch wiederholt.';
$string['connectedmoodlecourse'] = 'Verbundener Moodle-Kurs';
$string['connectedmoodlecourse_help'] = 'Wählen Sie "Neuen Kurs erstellen...", wenn Sie wollen, dass ein neuer Moodle-Kurs für diese Buchungsoption angelegt werden soll.';
$string['consumeatonce'] = 'Alle Credits müssen in einer Buchung verbraucht werden';
$string['consumeatonce_help'] = 'Die Nutzer:innen haben nur einen einzigen Buchungsschritt, bei dem alle Wahlfächer gebucht werden müssen.';
$string['contains'] = 'beinhaltet (Text)';
$string['containsinarray'] = 'Teilnehmer:in hat einen dieser Werte zumindest teilweise (Komma getrennt)';
$string['containsnot'] = 'beinhaltet nicht (Text)';
$string['containsnotinarray'] = 'Teilnehmer:in keinen dieser Werte auch nur teilweise (Komma getrennt)';
$string['containsnotplain'] = 'beinhaltet nicht';
$string['containsplain'] = 'beinhaltet';
$string['coolingoffperiod'] = 'Stornierung möglich nach x Sekunden';
$string['coolingoffperiod_desc'] = 'Um zu vermeiden, dass Nutzer:innen z.B. irrtümlich durch zu schnelles Klicken auf den Buchen-Button wieder stornieren, kann eine Cooling Off Period in Sekunden eingestellt werden. In dieser Zeit ist Stornieren nicht möglich. Nicht mehr als wenige Sekunden einstellen, die Wartezeit wird den User:innen nicht extra angezeigt.';
$string['copy'] = 'Kopie';
$string['copycircumventlink'] = 'Zugangslink für Außenstehende kopieren';
$string['copymail'] = 'Eine Kopie der Bestätigungsmail an den Buchungsverwalter senden';
$string['copyonlythisbookingurl'] = 'Diese Buchungs-URL kopieren';
$string['copypollurl'] = 'Umfrage-URL kopieren';
$string['copytoclipboard'] = 'In die Zwischenablage kopieren: Strg+C, Enter';
$string['copytotemplate'] = 'Buchungsoption als Vorlage speichern';
$string['copytotemplatesucesfull'] = 'Buchungsoption erfolgreich als Vorlage gespeichert';
$string['course'] = 'Moodle-Kurs';
$string['coursecalendarurl'] = "Kurskalenderlink";
$string['coursecategorysync'] = 'Kursbereichs-Synchronisation';
$string['coursedate'] = 'Kurstermin';
$string['coursedoesnotexist'] = 'Die Kursnummer {$a} existiert nicht';
$string['courseduplicating'] = 'Diesen Eintrag NICHT ENTFERNEN. Moodle-Kurs wird mit der nächsten Ausführung des CRON-Tasks kopiert.';
$string['courseendtime'] = 'Kursende';
$string['coursehidden'] = 'Verborgener Kurs';
$string['courseid'] = 'Kurs, in den eingeschrieben wird';
$string['courselink'] = "Link zum Kurs in Beziehung mit Buchungsoption";
$string['courselist'] = 'Zeige alle Buchungsoptionen einer Buchungsinstanz';
$string['coursename'] = "Name des verknüpften Kurses";
$string['coursepageshortinfo'] = 'Wenn Sie diesen Kurs buchen wollen, klicken Sie auf "Verfügbare Optionen anzeigen", treffen Sie eine Auswahl und klicken Sie auf "Jetzt buchen".';
$string['coursepageshortinfolbl'] = 'Kurzinfo';
$string['coursepageshortinfolbl_help'] = 'Geben Sie den Kurzinfo-Text ein, der auf der Kursseite angezeigt werden soll.';
$string['courses'] = 'Kurse';
$string['coursesheader'] = 'Moodle-Kurs';
$string['courseshortname'] = 'Kurzname (shortname) des Kurses';
$string['coursestart'] = 'Starten';
$string['coursestarttime'] = 'Kursbeginn';
$string['courseurl'] = 'Kurs-URL';
$string['createcompetencylink'] = '<a href="{$a}" class="btn btn-outline-secondary" target="_blank" rel="noopener noreferrer">
Neue Kompetenz erstellen (in Kompetenzrahmen) </a>';
$string['created'] = 'Erstellt';
$string['createdbywunderbyte'] = 'Dieses Buchungsmodul wurde von der Wunderbyte GmbH entwickelt';
$string['createfield'] = 'Neues dynamisches Dropdown-Feld erstellen';
$string['createical'] = 'Termin(e) erstellen';
$string['createnewbookingoption'] = 'Neue Buchungsoption';
$string['createnewbookingoptionfromtemplate'] = 'Neue Buchungsoption von Vorlage erstellen';
$string['createnewmoodlecourse'] = 'Erstelle neuen, leeren Moodle-Kurs';
$string['createnewmoodlecoursefromtemplate'] = 'Erstelle neuen Kurs von Template';
$string['createnewmoodlecoursefromtemplate_help'] = 'Vorlagen können nur verwendet werden, wenn sie das in den Einstellugnen definierte Tag haben und wenn die Nutzer:in folgende Rechte auf den Vorlagen-Kurs besitzt:
<br>
Am einfachsten ist es, in den Vorlagen-Kurs als Lehrende eingeschrieben zu sein.
<br>
moodle/course:view
moodle/backup:backupcourse
moodle/restore:restorecourse
moodle/question:add
';
$string['createnewmoodlecoursefromtemplateinfo'] = '<div class="alert alert-warning" role="alert">Der Moodle-Kurs wird beim Speichern sofort erstellt. Die Inhalte werden jedoch im Hintergrund aus der Vorlage kopiert und es kann einen Moment dauern, bis sie sichtbar sind.</div>';
$string['createnewmoodlecoursefromtemplatewithusers'] = 'Übernehme die Nutzer:innen des Vorlagenkurses in den neuen Kurs';
$string['createoptionsfromoptiondate'] = 'Für jeden Einzeltermin eine neue Buchungsoption erstellen';
$string['createoptionsfromoptiondatedone'] = 'Die Buchungsoption wurde in {$a} Buchungsoptionen aufgeteilt.';
$string['createoptionsfromoptiondatenotpossible'] = 'Diese Buchungsoption kann nicht aufgeteilt werden. Nur Buchungsoptionen mit mindestens zwei Terminen können aufgeteilt werden (keine Slot-Buchungsoptionen).';
$string['credits'] = 'Credits';
$string['credits_help'] = 'Wie viele Credits bei der Buchung dieser Option verbraucht werden.<br>
<b>Slot-Buchung:</b> Die Credits gelten pro Slot. 3 Slots kosten 3-mal diese Zahl.
Die Credits werden abgezogen, wenn die Buchung gespeichert wird. Wird ein Slot storniert (von der Person vor der Stornofrist oder vom Personal),
werden seine Credits zurückgegeben. Das Verschieben eines Slots auf eine andere Zeit ändert die Credits nicht.';
$string['creditsmessage'] = 'Noch {$a->creditsleft} von insgesamt {$a->maxcredits} Credits verfügbar.';
$string['csvfile'] = 'CSV Datei';
$string['currentcategory'] = 'Kurskategorie der Buchungsoption';
$string['custombulkmessagesent'] = 'Persönl. Nachricht als Rundmail gesendet (> 75% der TN, mind. 3 TN)';
$string['customdatesbtn'] = '<i class="fa fa-plus-square"></i> Benutzerdefinierte Termine...';
$string['customfield'] = 'Benutzerdefiniertes Feld, dessen Wert in den Buchungsoptionseinstellungen angegeben wird und in der Buchungsoptionsübersicht angezeigt wird';
$string['customfieldchanged'] = 'Benutzerdefiniertes Feld geändert';
$string['customfieldconfigure'] = 'Booking: Benutzerdefinierte Buchungsoptionsfelder';
$string['customfielddef'] = 'Benutzerdefiniertes Buchungsoptionsfeld';
$string['customfielddesc'] = 'Definieren Sie den Wert dieses Feldes in den Buchungsoptionseinstellungen.';
$string['customfieldicon'] = 'Icon für {$a->name} ({$a->shortname})';
$string['customfieldicondesc'] = 'Font-Awesome-Klasse des Symbols, das vor diesem Feld angezeigt werden soll, z. B. <code>fa-map-marker</code>. Leer lassen für kein Symbol.';
$string['customfieldname'] = 'Feldname';
$string['customfieldname_help'] = 'Sie können einen beliebigen Feldnamen angeben. <br>
                                    Die Spezial-Feldnamen
                                    <ul>
                                        <li>TeamsMeeting</li>
                                        <li>ZoomMeeting</li>
                                        <li>BigBlueButtonMeeting</li>
                                    </ul> zeigen in Kombination mit einem Link im Feld "Wert" einen Button mit dem Link an,
                                    der nur während des Meetings (und kurz davor) sichtbar ist.';
$string['customfieldoptions'] = 'Liste der möglichen Werte';
$string['customfields'] = 'Benutzerdefinierte Felder';
$string['customfieldsforfilter'] = 'Benutzerdefinierte Felder, die als Filtermöglichkeit angezeigt werden sollen';
$string['customfieldsforview'] = 'Benutzerdefinierte Felder, die bei jeder Buchungsoption in der Übersicht angezeigt werden sollen';
$string['customfieldsforview:globalhint'] = 'Wenn hier keine benutzerdefinierten Felder ausgewählt sind, werden jene angezeigt, die in der globalen Einstellung <a href="{$a}" target="_blank">booking | customfieldsforview</a> ausgewählt sind.';
$string['customfieldsforview_desc'] = 'Ausgewählte benutzerdefinierte Buchungsoptionsfelder werden bei jeder Buchungsoption in der Übersicht der Buchungsoptionen aller Buchungsinstanzen angezeigt.
Definiert eine Buchungsinstanz eigene Felder in ihren Instanz-Einstellungen, werden für diese Instanz nur diese angezeigt.';
$string['customfieldsforviewinstance'] = 'Benutzerdefinierte Felder, die bei den Buchungsoptionen dieser Buchungsinstanz in der Übersicht angezeigt werden sollen';
$string['customfieldsforviewinstance_help'] = 'Ausgewählte benutzerdefinierte Buchungsoptionsfelder werden in der Übersicht der Buchungsoptionen dieser Buchungsinstanz angezeigt.
Werden hier keine Felder ausgewählt, werden die in den Plugin-Einstellungen (Website-Administration > Plugins > Aktivitäten > Buchung) global ausgewählten Felder angezeigt.
In den Plugin-Einstellungen kann für jedes benutzerdefinierte Feld ein Icon festgelegt werden.
Ist kein Icon hinterlegt, wird ein Standard-Icon (Puzzleteil) verwendet.';
$string['customfieldsplaceholdertext'] = 'Benutzerdefinierte Profilfelder & benutzerdefinierte Felder von Buchungsoptionen können über ihren Kurznamen (shortname) referenziert werden, z.B. {meinkurzname}. Mit an den Kurznamen eines Profilfelds angehängtem "-related" (z.B. {meinkurzname-related}) wird der Wert der betroffenen Person des auslösenden Ereignisses (z.B. der Person, für die gebucht wurde) statt der Person, die die Nachricht erhält, eingesetzt.';
$string['customfieldtype'] = 'Feldtyp';
$string['customfieldvalue'] = 'Wert';
$string['customfieldvalue_help'] = 'Sie können einen beliebigen Wert für das Feld angeben (Text, Zahl oder HTML).<br>
                                    Sollten Sie einen der Spezial-Feldnamen
                                    <ul>
                                        <li>TeamsMeeting</li>
                                        <li>ZoomMeeting</li>
                                        <li>BigBlueButtonMeeting</li>
                                    </ul> verwendet haben, geben Sie den vollständigen Link zum Meeting beginnend mit https:// oder http:// an.';
$string['customform'] = "Customform";
$string['customformedited'] = 'Formularwerte bearbeitet';
$string['customformeditedhistory'] = 'Der Formularwert "{$a->label}" wurde von "{$a->oldvalue}" zu "{$a->newvalue}" geändert.';
$string['customformeditordelete'] = 'Dieses Formularelement löschen';
$string['customformeditorinsert'] = 'Neues Formularelement darunter einfügen';
$string['customformeditormovedown'] = 'Formularelement nach unten verschieben';
$string['customformeditormoveup'] = 'Formularelement nach oben verschieben';
$string['customformnotchecked'] = 'Noch nicht akzeptiert.';
$string['customformparams_desc'] = "Benutze die Parameter aus der customform.";
$string['customformparamsvalue'] = "Customform Parameter";
$string['customformprefillenabled'] = 'Vorausfüllen des benutzerdefinierten Formulars per URL aktivieren';
$string['customformprefillenabled_desc'] = 'Erlaubt das Vorausfüllen von Werten über URL-Parameter der optionview und zeigt Hinweise zu den Vorausfüll-Schlüsseln in der Konfiguration des benutzerdefinierten Formulars an.';
$string['customformselectoptions'] = '<div class="alert alert-info" role="alert">
    <i class="fa fa-info-circle"></i>
    <span><b>Werte für Auswahl können folgendermaßen angeben werden:</b> <br>
    key => Anzeigename <br>
    Details und weitere optionale Werte: <br>
    key (<i>Sollte keine Abstände oder Sonderzeichen enthalten</i>) => <br>
    Anzeigename (<i>Wird den Nutzer:innen angezeigt</i>) => <br>
    Maximalanzahl der Buchungen (<i>Gesamtverfügbarkeit für alle Nutzer:innen gemeinsam, wird Nutzer:innen angezeigt</i>) => <br>
    Preis (<i>Kann mit dem definierten Preiskategoriefeld modifiziert werden, wird Nutzer:innen angezeigt</i>) => <br>
    Erlaubte Nutzer:innen (<i>Userids von jeden Personen, denen diese Option zur Verfügung steht</i>) <br>
    <b>Beispiel:</b> <br>
    choose => Auswählen... <br>
    singleroom => Einzelzimmer => 10 => 100 => 1,2,3,4,5 <br>
    doubleroom => Doppelzimmer => 5 => student:100,expert:200,default:150 => 1,2,3,4,5
    </span>
    </div>';
$string['customlabelsdeprecated'] = '[VERALTET] Benutzerdefinierte Bezeichnungen';
$string['custommessageattachment'] = 'Anhang';
$string['custommessageattachment_help'] = 'Optional eine Datei hochladen, die der E-Mail als Anhang beigefügt wird. Die Datei wird unmittelbar nach dem Versand aller E-Mails gelöscht.';
$string['custommessagerecipients'] = 'Empfänger';
$string['custommessagerecipients_help'] = 'Alle aktuell ausgewählten Nutzer sind vorausgewählt. Entfernen Sie hier Nutzer, die keine Nachricht erhalten sollen.';
$string['custommessagerecipientsall'] = 'Alle gebuchten Nutzer:innen dieser Buchungsoption ({$a})';
$string['custommessagerecipientsshow'] = 'Empfänger:innen anzeigen';
$string['custommessagesender'] = 'Absender';
$string['custommessagesent'] = 'Persönliche E-Mail gesendet';
$string['custommessagessentto'] = 'Persönliche E-Mails wurden an folgende Personen gesendet: {$a}';
$string['customprofilefield'] = 'Custom profile field to check';
$string['customprofilefieldvalue'] = 'Custom profile field value to check';
$string['customuserprofilefield'] = "Benutzerdefiniertes User Profilfeld";
$string['customuserprofilefield_help'] = "Wenn Sie ein Benutzerdefiniertes User Profilfeld auswählen, ist der Preis-Teil der Kampagne nur für Nutzer:innen wirksam, die auch einen bestimmten Wert in einem bestimmten Profilfeld haben.";
$string['dashboardsummary'] = 'Allgemein';
$string['dashboardsummary_desc'] = 'Enthält Konfiguration und Einstellungen für die gesamte Moodle Seite.';
$string['dataincomplete'] = 'Der Datensatz mit "componentid" {$a->id} ist unvollständig und konnte nicht gänzlich eingefügt werden. Überprüfen Sie das Feld "{$a->field}".';
$string['datasource:bookinganswers'] = 'Buchungsantworten';
$string['datasource:bookingmessages'] = 'Gesendete Buchungsnachrichten';
$string['datasource:bookingoptions'] = 'Buchungsoptionen';
$string['dateandtime'] = 'Datum und Uhrzeit';
$string['dateerror'] = 'Falsche Datumsangabe in Zeile {$a}: ';
$string['datenotset'] = 'Datum nicht angegeben';
$string['dateparseformat'] = 'Datumsformat';
$string['dateparseformat_help'] = 'Bitte Datum so wie es im CSV definiert wurde verwenden. Hilfe unter <a href="http://php.net/manual/en/function.date.php">Datumsdokumentation</a> für diese Einstellung.';
$string['daterange'] = 'Zeitraum (erster - letzter Termin)';
$string['dates'] = 'Termine';
$string['datesandentities'] = 'Termine mit Orten';
$string['datescompact'] = 'Termine in Kompaktform: eine Zeile pro Tag, Uhrzeiten am selben Tag zusammengefasst';
$string['datesheader'] = 'Termine';
$string['dateswithduration'] = 'Zeitraum mit Dauer (Beginn - Ende und berechnete Stunden)';
$string['dayofweek'] = 'Wochentag';
$string['dayofweektime'] = 'Tag & Uhrzeit';
$string['days'] = '{$a} Tage';
$string['daysafter'] = '{$a} Tag(e) danach';
$string['daysbefore'] = '{$a} Tag(e) davor';
$string['daystonotify'] = 'Wie viele Tage vor Kursbeginn soll an die Teilnehmenden eine Benachrichtigung gesendet werden?';
$string['daystonotify2'] = 'Zweite Teilnehmerbenachrichtigung vor Veranstaltungsbeginn';
$string['daystonotify_help'] = "Funktioniert nur, wenn ein Beginn- und Enddatum für die Buchungsoption gesetzt sind. Wenn Sie 0 eingeben, wird die Benachrichtigung deaktiviert.";
$string['daystonotifysession'] = 'Benachrichtigung n Tage vor Beginn';
$string['daystonotifysession_help'] = "Wie viele Tage vor Beginn dieser Session soll an die Teilnehmenden eine Benachrichtigung gesendet werden?
Geben Sie 0 ein, um die E-Mail-Benachrichtigung für diese Session zu deaktivieren.";
$string['daystonotifysessionrulenooverride'] = 'Anzahl Tage nicht überschreiben (Regel normal anwenden)';
$string['daystonotifysessionruleoverride'] = 'Anzahl Tage vor Beginn';
$string['daystonotifysessionruleoverride_help'] = 'Hier können Sie die Anzahl der Tage aus der (oder den) Buchungsregel(n) für diesen einen Termin überschreiben.';
$string['daystonotifyteachers'] = 'Wie viele Tage vor Kursbeginn soll an die Trainer:innen eine Benachrichtigung gesendet werden?';
$string['deduction'] = 'Abzug';
$string['deductionnotpossible'] = 'Da alle Trainer:innen bei diesem Termin anwesend waren kann kein Abzug eingetragen werden.';
$string['deductionreason'] = 'Grund für den Abzug';
$string['defaultbookingoption'] = 'Standardeinstellungen für Buchungsoptionen';
$string['defaultcanceldate'] = 'Standardeinstellungen des Stornodatums';
$string['defaultcanceldate_desc'] = 'Hier kann festgelegt werden, welche Voreinstellung in der Buchungsinstanz zur Stornierbarkeit ausgewählt sein soll.';
$string['defaultdateformat'] = 'j.n.Y H:i:s';
$string['defaultnooverlappingoncreate'] = 'Standard-Überschneidungsbehandlung für neue Buchungsoptionen';
$string['defaultnooverlappingoncreate:blocking'] = 'Blockierend (Buchung bei Überschneidung verhindern)';
$string['defaultnooverlappingoncreate:disabled'] = 'Deaktiviert (keine Einschränkung vorausgewählt)';
$string['defaultnooverlappingoncreate:warning'] = 'Warnung (Hinweis anzeigen, Buchung erlauben)';
$string['defaultnooverlappingoncreate_desc'] = 'Falls aktiviert, wird bei neu erstellten Buchungsoptionen im Formular die Überschneidungs-Bedingung mit dem gewählten Modus vorausgewählt.';
$string['defaultoptionsort'] = 'Standardsortierung nach Spalte';
$string['defaultpricecategoryinfoalert'] = 'Die erste Preiskategorie hat immer den Identifier "default" und kann nicht deaktiviert werden.';
$string['defaultpricecategoryname'] = 'Standardpreiskategorie (Name)';
$string['defaultpriceformula'] = "Preisformel";
$string['defaultpriceformuladesc'] = "Das JSON Objekt erlaubt die Konfiguation der automatischen Preisberechnung.";
$string['defaulttemplate'] = 'Standard-Vorlage';
$string['defaulttemplatedesc'] = 'Standard-Vorlage für neue Buchungsoptionen';
$string['defaultvalue'] = 'Standardpreis';
$string['defaultvalue_help'] = 'Geben Sie einen Standardpreis für jeden Preis in dieser Kategorie ein. Natürlich kann dieser Wert später überschrieben werden.';
$string['definecmidforshortcode'] = "Um diesen Shortcode verwenden zu können, muss die cmid einer Booking instanz folgendermaßen zum shortcode hinzugefügt werden: [courselist cmid=23]";
$string['definedresponsiblecontactrole'] = 'Rolle für verantwortliche Kontaktperson einer Buchungsoption festlegen';
$string['definedresponsiblecontactrole_desc'] = 'Wird eine verantwortliche Kontaktperson zu einer Buchungsoption hinzugefügt, erhält sie im zugehörigen verbundenen Moodle-Kurs die ausgewählte Rolle.';
$string['definedteacherrole'] = 'Rolle für Trainer:innen einer Buchungsoption festlegen';
$string['definedteacherrole_desc'] = 'Wird ein:e Trainer:in einer Buchungsoption hinzugefügt, erhält sie im zugehörigen Kurs die ausgewählte Rolle.';
$string['definefieldofstudy'] = 'Sie können hier alle Buchungsoptionen aus dem gesamten Studienbereich anzeigen lassen. Damit dies funktioniert,
 verwenden Sie Gruppen mit dem Namen Ihres Studiengangs. Bei einem Kurs, der in "Psychologie" und "Philosophie" verwendet wird,
 haben Sie zwei Gruppen, die nach diesen Studiengängen benannt sind. Folgen Sie diesem Schema für alle Ihre Kurse.
 Fügen Sie nun das benutzerdefinierte Buchungsoptionsfeld mit dem Shortname "recommendedin" hinzu, in das Sie die kommagetrennten
 Shortcodes derjenigen Kurse, in denen eine Buchungsoption empfohlen werden soll, eintragen. Wenn ein:e Benutzer:in Teil der
 Gruppe "Philosophie" ist, werden ihm:ihr alle Buchungsoptionen aus Kursen angezeigt, in denen mindestens einer der "Philosophie"-Kurse empfohlen wird.';
$string['delcustfield'] = 'Dieses Feld und alle dazugehörenden Einstellungen in den Buchungsoptionen löschen';
$string['delete'] = 'Löschen';
$string['deleteallchildren'] = 'Alle folgenden Buchungsoptionen löschen';
$string['deletebooking'] = 'Buchung löschen';
$string['deletebookingaction'] = 'Diese Aktion nach der Buchung löschen';
$string['deletebookingcampaign'] = 'Kampagne löschen';
$string['deletebookingcampaignconfirmtext'] = 'Wollen Sie die folgende Kampagne wirklich löschen?';
$string['deletebookinglong'] = 'Wollen Sie diese Buchung wirklich löschen?';
$string['deletebookingrule'] = 'Regel löschen';
$string['deletebookingruleconfirmtext'] = 'Wollen Sie die folgende Regel wirklich löschen?';
$string['deletecategory'] = 'Löschen';
$string['deletecertificatecondition'] = 'Zertifikatsbedingung löschen';
$string['deletecertificateconditionconfirmtext'] = 'Möchten Sie die folgende Zertifikatsbedingung wirklich löschen?';
$string['deletecertificateconditionusedby'] = 'Diese Bedingung wird als Baustein in folgenden Kombinationen verwendet und wird daraus entfernt: {$a}';
$string['deletecheckedanswersbody'] = 'Wollen Sie die ausgewählten Buchungen wirklich löschen?';
$string['deleteconditionsfrombookinganswer'] = 'Userdaten aus Buchungsformular löschen';
$string['deletecustomfield'] = 'Feld löschen?';
$string['deletecustomfield_help'] = 'Achtung: Wenn Sie diese Checkbox aktivieren, wird das zugehörige Feld beim Speichern gelöscht!';
$string['deleted'] = 'Gelöscht';
$string['deletedatafrombookinganswer'] = 'Userdaten aus Buchungsformular löschen';
$string['deletedatafrombookingansweradhoc'] = 'Booking: Userdaten von Buchungsoption löschen (adhoc task)';
$string['deletedbookings'] = 'Gelöschte Buchungen';
$string['deletedbookingusermessage'] = 'Guten Tag {$a->participant},
Die Buchung für {$a->title} wurde erfolgreich storniert
';
$string['deletedbookingusersubject'] = 'Stornobestätigung für {$a->title}';
$string['deletedrule'] = 'Buchungsoption erfolgreich gelöscht';
$string['deletedtext'] = 'Stornierungsbenachrichtigung (0 eingeben zum Ausschalten)';
$string['deletedtextmessage'] = 'Folgende Buchung wurde storniert: {$a->title}
Nutzer/in: {$a->participant}
Titel: {$a->title}
Datum: {$a->startdate} {$a->starttime} - {$a->enddate} {$a->endtime}
Kurs: {$a->courselink}
Link: {$a->bookinglink}
';
$string['deletedtextsubject'] = 'Storno von {$a->title}, User: {$a->participant}';
$string['deletedusers'] = 'Gelöschte Nutzer:innen';
$string['deleteholiday'] = 'Eintrag löschen';
$string['deleteinfoscheckboxadmin'] = 'Die vom User angegebenen Daten löschen, nachdem die Option beendet wurde.';
$string['deleteinfoscheckboxadminwarning'] = '<div class="alert alert-warning style="margin-left: 200px;">
<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
<span>Für die Ausführung muss eine entsprechende <a target="_blank" href="{$a}">Buchungsregel (Booking Rule)</a> aktiviert werden</span></div>';
$string['deleteoptiondate'] = 'Termin entfernen';
$string['deleteperformancemeasurement'] = 'Wollen Sie die Messung endgültig löschen?';
$string['deleteperformancemeasurements'] = 'Wollen Sie alle Messungen zu diesem Shortcode endgültig löschen?';
$string['deleteresponsesactivitycompletion'] = 'Alle Benutzer:innen mit abgeschlossener Aktivität löschen: {$a}';
$string['deleterule'] = 'Löschen';
$string['deletesemester'] = 'Semester löschen';
$string['deletesubcategory'] = 'Löschen Sie zuerst alle Unterkategorien dieser Kategorie!';
$string['deletethisbookingoption'] = 'Diese Buchungsoption löschen';
$string['deleteuserfrombooking'] = 'Buchung für Nutzer:innen wirklich stornieren?';
$string['delimiterbookingoptionsfromcondition'] = '<br>';
$string['delnotification'] = 'Sie haben {$a->del} von {$a->all} Benutzer:innen gelöscht. Benutzer:innen, die die Aktivität abgeschlossen haben, können nicht gelöscht werden!';
$string['delnotificationactivitycompletion'] = 'Sie haben {$a->del} von {$a->all} Benutzer:innen gelöscht. Benutzer:innen, die die Aktivität abgeschlossen haben, können nicht gelöscht werden!';
$string['deny'] = 'Verweigern';
$string['denybooking'] = 'Verweigern';
$string['denybookinglong'] = 'Wollen Sie diese Buchung wirklich verweigern?';
$string['department'] = 'Abteilung';
$string['deputiesalreadyset'] = 'Ihre aktuellen Stellvertreter:in(nen):';
$string['description'] = 'Beschreibung';
$string['descriptionmaxlength'] = 'Maximale Länge der Beschreibung';
$string['descriptionmaxlength_desc'] = 'Die Beschreibung einer Buchungsoption kann nicht länger sein';
$string['details'] = 'Details';
$string['disablebookingforinstance'] = 'Keine Option dieser Buchungsinstanz soll buchbar sein';
$string['disablebookingusers'] = 'Buchung von Teilnehmer:innen deaktivieren - "Jetzt buchen" Button unsichtbar schalten';
$string['disablecancel'] = "Stornieren dieser Buchungsoption nicht möglich";
$string['disablecancelforinstance'] = "Stornieren für die gesamte Instanz deaktivieren.
(Wenn Sie diese Einstellung aktivieren können Buchungsoptionen, die sich in dieser Instanz befinden, nicht storniert werden.)";
$string['disablepricecategory'] = 'Deaktiviere Preiskategorie';
$string['disablepricecategory_help'] = 'Wenn Sie eine Preiskategorie deaktivieren, kann diese nicht mehr benützt werden.';
$string['displayemptyprice'] = 'Preis anzeigen wenn dieser 0 ist';
$string['displayemptyprice_desc'] = 'Wenn eine Buchungsoption Preise für einige Preiskategorien hat und für andere nicht, können Sie entscheiden, ob Nutzer:innen, für die die Option kostenlos ist, den Preis 0 angezeigt bekommen oder ob der Preis komplett ausgeblendet wird.';
$string['displayinfoaboutrules'] = 'Warnung anzeigen, dass Regeln aktiviert werden müssen?';
$string['displayloginbuttonforbookingoptions'] = 'Zeige in Buchungsoption Button an, der zur Loginseite führt';
$string['displayloginbuttonforbookingoptions_desc'] = 'Wird nur für nicht eingeloggte Benutzer angezeigt';
$string['displayshoppingcarthistory'] = 'Warenkorb Transaktionen bei "Meine Buchungen" anzeigen';
$string['displayshoppingcarthistory_desc'] = 'Sollen die vergangenen Transaktionen, Buchungsbesätigungen etc. wie im Warenkorb-Shortcode [shoppingcarthistory] auf der Seite "Meine Buchungen" (mybookings.php) angezeigt werden?';
$string['displaytext'] = "Text anzeigen";
$string['documentation'] = 'Buchungs-Dokumentation';
$string['dontaddpersonalevents'] = 'Keine Einträge im persönlichen Kalender erstellen.';
$string['dontaddpersonaleventsdesc'] = 'Für jede Buchung und alle Termine werden eigene Einträge im persönlichen Kalender der Teilnehmer:innen erstellt. Für eine bessere Performance auf sehr intensiv genutzten Seiten kann diese Funktion deaktiviert werden. Wird sie wieder aktiviert, erstellt ein Hintergrund-Task die fehlenden Einträge aller gebuchten Teilnehmer:innen für alle zukünftigen Termine.';
$string['dontapply'] = 'Nicht anwenden';
$string['dontmove'] = 'Nicht bewegen';
$string['dontusefuction'] = 'Nicht benutzen';
$string['dontusetemplate'] = 'Vorlage nicht verwenden';
$string['download'] = 'Download';
$string['downloadallresponses'] = 'Alle Buchungen herunterladen';
$string['downloaddemofile'] = 'Demofile herunterladen';
$string['downloadusersforthisoptionods'] = 'Nutzer:innen im .ods-Format herunterladen';
$string['downloadusersforthisoptionxls'] = 'Nutzer:innen im  .xls-Format herunterladen';
$string['doyouwanttobook'] = 'Wollen Sie <b>{$a}</b> buchen?';
$string['duedate'] = 'Fälligkeitsdatum';
$string['duplicatebookingoption'] = 'Diese Buchungsoption duplizieren';
$string['duplicatemoodlecourses'] = 'Moodle-Kurs duplizieren';
$string['duplicatemoodlecourses_desc'] = 'Wenn diese Einstellung aktiviert ist, dann wird beim Duplizieren einer Buchungsoption
auch der verbundene Moodle-Kurs dupliziert (Achtung: Nutzer:innen-Daten des Moodle-Kurses werden nicht mit-dupliziert!).
Da das Duplizieren asynchron über einen Adhoc-Task gemacht wird, stellen Sie bitte sicher, dass der CRON-Task regelmäßig läuft.';
$string['duplicatename'] = 'Diese Bezeichnung für eine Buchungsoption existiert bereits. Bitte wählen Sie eine andere.';
$string['duplication'] = 'Duplizierung';
$string['duplicationrestore'] = 'Buchungsinstanzen: Duplizieren, Backup und Wiederherstellen';
$string['duplicationrestorebookingoptions'] = 'Buchungsoptionen inkludieren <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoredesc'] = 'Hier können Sie einstellen, welche Informationen beim Duplizieren bzw. beim Backup / Wiederherstellen von Buchungsinstanzen inkludiert werden sollen.';
$string['duplicationrestoreentities'] = 'Entities inkludieren';
$string['duplicationrestoreoption'] = 'Buchungsoptionen: Duplizieren <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoreoption_desc'] = 'Spezielle Einstellungen für das Duplizieren von Buchungsoptionen.';
$string['duplicationrestoreprices'] = 'Preise inkludieren';
$string['duplicationrestorerules'] = 'Buchungsregeln inkludieren <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoresubbookings'] = 'Zusatzbuchungen inkludieren <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['duplicationrestoreteachers'] = 'Trainer:innen inkludieren';
$string['duration'] = "Dauer";
$string['duration:minutes'] = 'Dauer (Minuten)';
$string['duration:units'] = 'Einheiten ({$a} min)';
$string['durationforcertificate'] = '{$a->hours} Stunde(n) {$a->minutes} Minuten';
$string['easyavailability:overbook'] = 'Sogar dann, wenn der Kurs <b>ausgebucht</b> ist';
$string['easyavailability:selectusers'] = 'Ausgewählte Nutzer:innen dürfen außerhalb der Buchungszeiten buchen';
$string['easyavailabilitypreviouslybooked'] = 'Einfache bereits gebuchte Voraussetzung';
$string['easyavailabilityselectusers'] = 'Einfache Nutzer:innen Voraussetzung';
$string['easybookingclosingtime'] = 'Einfache Buchungsendzeit';
$string['easybookingopeningtime'] = 'Einfache Buchungsstartzeit';
$string['easytext'] = 'Einfacher, nicht veränderbarer Text';
$string['editaction'] = "Editiere Action";
$string['editbookingoption'] = 'Buchungsoption bearbeiten';
$string['editbookingoptions'] = 'Buchungsoptionen bearbeiten';
$string['editcampaign'] = 'Kampagne bearbeiten';
$string['editcategory'] = 'Bearbeiten';
$string['editcertificatecondition'] = 'Bearbeiten';
$string['editcustomformvalues'] = 'Formularwerte bearbeiten';
$string['editingoptiondate'] = 'Sie bearbeiten gerade diesen Termin';
$string['editinstitutions'] = 'Institutionen bearbeiten';
$string['editnoteinstructions'] = 'Strg+Enter zum Speichern, Escape zum Abbrechen';
$string['editoptionsrequirecourselogin'] = 'Kurs-Login für das Bearbeiten von Buchungsoptionen erforderlich';
$string['editoptionsrequirecourselogin_desc'] = 'Wenn aktiviert (Standard), müssen Nutzer:innen im Kurs eingeschrieben sein (oder der Kurs muss Gastzugang erlauben), um das Formular für Buchungsoptionen (editoptions.php) zu öffnen. Wenn deaktiviert, reicht ein Login auf der Seite; die Rechteprüfungen des Formulars gelten weiterhin, bearbeiten können also nur Trainer:innen der Buchungsoption oder Nutzer:innen mit den nötigen Rechten.';
$string['editoptionsreturnurl'] = 'Rücksprungseite nach dem Bearbeiten ohne Kurs-Login';
$string['editoptionsreturnurl_desc'] = 'Seite (lokale URL, z. B. /local/mypage/index.php), auf die Trainer:innen, die nicht im Kurs eingeschrieben sind, nach dem Speichern oder Abbrechen des Formulars für Buchungsoptionen weitergeleitet werden. Wird nur verwendet, wenn "Kurs-Login für das Bearbeiten von Buchungsoptionen erforderlich" deaktiviert ist. Wenn leer, kommen sie auf ihre Trainer:innen-Seite. Kontaktpersonen, die nicht im Kurs eingeschrieben sind, werden ebenfalls auf diese Seite weitergeleitet, wenn "Kontaktperson in verbundenen Moodle-Kurs einschreiben" deaktiviert ist. Für andere Nutzer:innen und für Nutzer:innen, die im Kurs eingeschrieben sind, ändert sich nichts.';
$string['editotherbooking'] = 'Andere Buchungsoptionen';
$string['editperformancemeasurement'] = 'Bearbeiten der Messung zum Shortcode {$a}';
$string['editrule'] = "Bearbeiten";
$string['editsubbooking'] = 'Bearbeite Zusatzbuchung';
$string['edittag'] = 'Bearbeiten';
$string['editteachers'] = 'Bearbeiten';
$string['editteacherslink'] = 'Lehrer:innen bearbeiten';
$string['educationalunitinminutes'] = 'Länge einer Unterrichtseinheit (Minuten)';
$string['educationalunitinminutes_desc'] = 'Hier können Sie die Länge einer Unterrichtseinheit in Minuten angeben. Diese wird zur Berechnung der geleisteten UEs herangezogen.';
$string['elective'] = "Wahlfach";
$string['electivedeselectbtn'] = 'Wahlfach abwählen';
$string['electiveforcesortorder'] = 'Trainer:in kann Reihenfolge vorgeben';
$string['electivenotbookable'] = 'Nicht buchbar';
$string['electivesbookedsuccess'] = 'Ihre ausgewählten Wahlfächer wurden erfolgreich gebucht.';
$string['electivesettings'] = 'Wahlfach Einstellungen';
$string['email'] = "E-Mail";
$string['emailbody'] = 'E-Mail Text';
$string['emailrelated'] = 'E-Mail-Adresse der betroffenen Person';
$string['emailsettings'] = 'E-Mail-Einstellungen <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['enable'] = 'Aktivieren';
$string['enablecompletionmincompleted'] = 'Mindestanzahl an Buchungsoptionen, in denen der/die Nutzer:in auf "Abgeschlossen" gesetzt werden muss';
$string['enablecompletionmincompleted_help'] = 'Ein:e Nutzer:in muss in mindestens so vielen Buchungsoptionen auf "Abgeschlossen" gesetzt werden, wie Sie hier angeben,
um die Buchungsaktivität (Buchungsinstanz) abzuschließen.
Um die Nutzer:innen als abgeschlossen markieren zu können, fügen Sie unter dem Punkt "Spalten und Felder anpassen" bei "Buchungen verwalten" das Feld "Abgeschlossen" hinzu.
Danach können die Optionen auf der Berichtsseite als abgeschlossen markiert werden. Das kann von Trainer:in, Kursersteller:in oder Manager:in durchgeführt werden.';
$string['enablecompletionminnumber'] = 'Mindestanzahl: ';
$string['enablefavoritestoggle'] = 'Buchungs-Favoriten';
$string['enablefavoritestoggle_desc'] = 'Ermöglicht es Nutzer:innen, Buchungsoptionen als Favoriten zu markieren. Wenn aktiviert, erscheint bei jeder Buchungsoption ein Stern-Symbol, mit dem Nutzer:innen die Option zu ihrer persönlichen Favoritenliste hinzufügen oder daraus entfernen können. In den Einstellungen jeder Buchungsinstanz kann dann ein eigener Tab "Meine Favoriten" hinzugefügt werden.
<span class="text-danger">Bitte denken Sie daran, den Tab "Meine Favoriten" in den Einstellungen Ihrer Buchungsinstanzen hinzuzufügen, nachdem Sie diese Funktion aktiviert haben.</span>';
$string['enddate'] = "Enddatum";
$string['endtime'] = "Endzeit";
$string['endtimemeasurement'] = "Zeit der Messung";
$string['endtimenotset'] = 'Kursende nicht festgelegt';
$string['enforceorder'] = 'Erzwinge Reihenfolge';
$string['enforceorder_help'] = 'Nutzer:innen werden erst nach Abschluss des vorangegangene Kurses in den nächsten Kurs eingeschrieben.';
$string['enforceteacherorder'] = 'Reihenfolge der Trainer:innen erzwingen';
$string['enforceteacherorder_help'] = 'Benutzer:innen können die Reihenfolge der ausgewählten Optionen nicht selbst festlegen, sie wird von der Trainerin bzw. dem Trainer bestimmt';
$string['enrolementstatus'] = 'Modus der Kurseinschreibung';
$string['enrolledcomments'] = 'Nur Eingeschriebene können kommentieren';
$string['enrolledinoptions'] = 'bereits in Buchungsoptionen gebucht: ';
$string['enrolledratings'] = 'Nur Eingeschriebene können bewerten';
$string['enrolledusers'] = 'In den Kurs eingeschriebene Nutzer:innen';
$string['enrollimitbysemester'] = 'Semester schränkt die Kurseinschreibung ein';
$string['enrollimitbysemester_desc'] = 'Wenn aktiviert, werden Personen bei Buchungsoptionen mit Semester nur von Semesterbeginn bis Semesterende in den verknüpften Moodle-Kurs eingeschrieben. Wenn nicht aktiviert, hat das Semester keinen Einfluss auf die Einschreibung: Gebuchte Personen werden ohne zeitliche Begrenzung eingeschrieben und behalten den Zugriff auf den Kurs, solange sie gebucht sind.';
$string['enrollink'] = 'Link zur Einschreibung';
$string['enrollink:0'] = 'Beim Einschreiben ist ein Fehler passiert';
$string['enrollink:1'] = 'Sie sind bereits in diesen Kurs eingeschrieben und können darauf zugreifen';
$string['enrollink:2'] = 'Sie sind erfolgreich eingeschrieben';
$string['enrollink:3'] = 'Ihr Einschreibelink ist leider fehlerhaft';
$string['enrollink:4'] = 'Es sind keine freien Plätze mehr in Ihrem Kontingent verfügbar';
$string['enrollink:5'] = 'Keine Gastnutzer erlaubt';
$string['enrollink:6'] = 'Ihre Anmeldung ist erfolgt und muss noch von einer berechtigten Person bestätigt werden.';
$string['enrollink:7'] = 'Einschreibung nicht möglich: {$a}';
$string['enrollink:8'] = 'Dieser Einschreibelink ist nicht mehr gültig, da die zugehörige Buchung storniert wurde.';
$string['enrollinkreceivedfrom'] = 'Einschreibelink erhalten von';
$string['enrollinkskipconditions'] = 'Bei Einschreibe-Links bestimmte Verfügbarkeitsbedingungen umgehen';
$string['enrollinkskipconditions_desc'] = 'Wählen Sie aus, welche Verfügbarkeitsbedingungen umgangen werden sollen, wenn ein Benutzer über einen Einschreibe-Link bucht.';
$string['enrollinktriggered'] = 'Einschreibe-Link Generierung ausgelöst';
$string['enrollinktriggered:description'] = 'Das Event als Grundlage für die automatische Generierung eines Einschreibe-Links wurde ausgelöst.';
$string['enrolmentstatus'] = 'Nutzer:innen erst zu Kursbeginn in den Kurs einschreiben (Standard: Nicht angehakt &rarr; sofort einschreiben.)';
$string['enrolmentstatus_help'] = 'Achtung: Damit die automatische Einschreibung funktioniert,
müssen Sie in den Einstellungen der Buchungsinstanz "Nutzer:innen automatisch einschreiben" auf "Ja" setzen.';
$string['enrolmultipleusers'] = 'Mehrere Nutzer:innen einschreiben';
$string['enrolmultipleusersformmode'] = 'Verhalten des Formular-Elements "Mehrere Nutzer:innen einschreiben"';
$string['enrolmultipleusersformmode:alsobookmyself'] = 'Person, die die Buchung für andere durchführt, nimmt immer selbst teil (und verbraucht einen der angegebenen Plätze)';
$string['enrolmultipleusersformmode:alsobookmyself:hint'] = 'Hinweis: Einer der angegebenen Plätze wird von Ihnen selbst verbraucht.';
$string['enrolmultipleusersformmode:checkbox'] = 'Person, die die Buchung für andere durchführt, darf selbst wählen, ob sie selbst teilnehmen möchte - Checkbox anzeigen (Standard)';
$string['enrolmultipleusersformmode:donotbookmyself'] = 'Person, die die Buchung für andere durchführt, nimmt niemals selbst teil (buchende Person verbraucht keinen Platz)';
$string['enrolmultipleusersformmode:donotbookmyself:hint'] = 'Sie nehmen nicht selbst an der Buchung teil, sondern buchen nur für andere Personen. Sie verbrauchen keinen der angegebenen Plätze.';
$string['enrolmultipleusersformmode_desc'] = 'Setzen Sie das Verhalten des Formular-Elements "Mehrere Nutzer:innen einschreiben".
Sie finden dieses Element im Bearbeitungsformular von Buchungsoptionen unter "Verfügbarkeit einschränken" &gt; "Formular muss vor der Buchung ausgefüllt werden"
&gt; Element "Mehrere Nutzer:innen einschreiben"';
$string['enrolusersaction:alert'] = '<div class="alert alert-info" role="alert">
<i class="fa fa-info-circle" aria-hidden="true"></i>
<span>
Geben Sie unter <b>Wert</b> die Standard-Anzahl der Nutzer:innen ein, für die gebucht werden soll (kann von der buchenden Person geändert werden).
Diese Funktion bezieht sich auch auf den ausgewählten Kurs im Bereich Moodle Kurse.
</span>
</div>';
$string['enroluserstowaitinglist'] = "Buchende Nutzer:innen auf die Warteliste setzen und erst nach Bestätigung einschreiben?";
$string['enroluserwhobookedtocourse'] = "Möchten Sie diese Option selbst auch absolvieren?";
$string['enroluserwhobookedtocoursewarning'] = "Wenn Sie nur einen Platz kaufen und selbst eingeschrieben werden, wird kein Einschreibelink generiert.";
$string['enternote'] = 'Geben Sie eine Notiz ein...';
$string['enteruserprofilefield'] = "Wähle Nutzer:innen nach eingegebenem Wert für Profilfeld. Achtung! Das betrifft ALLE Nutzer:innen auf der Plattform.";
$string['entervalidurl'] = 'Bitte geben Sie eine gültige URL an!';
$string['entities'] = 'Orte mit Entities Plugin auswählen';
$string['entitiesfieldname'] = 'Ort(e)';
$string['entity:recipient'] = 'Empfangende Person';
$string['entity:sender'] = 'Absendende Person';
$string['entity:supervisor'] = 'Vorgesetzte/r';
$string['entitybookinganswer'] = 'Buchungsantwort';
$string['entitybookingmessage'] = 'Buchungsnachricht';
$string['entitybookingoption'] = 'Buchungsoption';
$string['entitydeleted'] = 'Ort wurde gelöscht';
$string['entitytreefilter'] = 'Mehrstufiger Ortsfilter';
$string['entitytreefilter_desc'] = 'Den Ortsfilter als mehrstufigen Entity-Baum anzeigen (Ort → Gebäude → Stockwerk → Raum …) statt als flache Liste. Bei Auswahl eines Knotens werden alle untergeordneten Orte mit einbezogen. Erfordert das Plugin local_entities. Wenn deaktiviert, wird der einfache Textfilter für Orte verwendet (unverändert).';
$string['entitytreefiltershowlocationhovercard'] = '⤷ Hover-Karte für mehrstufige Standorte anzeigen';
$string['entitytreefiltershowlocationhovercard_desc'] = 'Bei Standorten mit drei oder mehr Hierarchie-Ebenen alle übergeordneten Ebenen beim Überfahren bzw. Fokussieren in einer kleinen Karte anzeigen. Wenn deaktiviert, wird nur "direkter Parent (Entity)" ohne Hover-Karte angezeigt.';
$string['entitytreefiltershowlocationimages'] = '⤷ Bilder in der Standort-Hover-Karte anzeigen';
$string['entitytreefiltershowlocationimages_desc'] = 'Bei Standorten mit drei oder mehr Hierarchie-Ebenen werden die übergeordneten Ebenen beim Überfahren bzw. Fokussieren in einer kleinen Karte angezeigt. Wenn aktiviert, werden die Bilder der Entities als kleine Vorschaubilder in dieser Karte dargestellt.';
$string['entitytreefiltertoplevelonly'] = '⤷ Ortsfilter: nur in oberster Ebene filtern';
$string['entitytreefiltertoplevelonly_desc'] = 'Im Ortsfilter nur die erste (oberste) Ebene des Entity-Baums anbieten. Die Auswahl eines Eintrags filtert alle Buchungsoptionen des gesamten Zweigs; die Unterebenen (z.&nbsp;B. einzelne Räume) werden nicht als eigene Filteroptionen angeboten. Wirkt nur zusammen mit dem mehrstufigen Ortsfilter.';
$string['equals'] = 'hat genau diesen Wert (Text oder Zahl)';
$string['equalsnot'] = 'hat nicht genau diesen Wert (Text oder Zahl)';
$string['equalsnotplain'] = 'hat nicht genau diesen Wert';
$string['equalsplain'] = 'hat genau diesen Wert';
$string['error:answernotinthisoption'] = 'Die Buchungsantwort (ID: {$a->answerid}) gehört nicht zur angegebenen Buchungsoption (ID: {$a->optionid}).';
$string['error:campaignend'] = 'Kampagnenende muss nach dem Kampagnenbeginn sein.';
$string['error:campaignstart'] = 'Kampagnenbeginn muss vor dem Kampagnenende liegen.';
$string['error:chooseint'] = 'Sie müssen hier eine ganze Zahl eingeben';
$string['error:choosevalue'] = 'Sie müssen hier einen Wert auswählen.';
$string['error:condition_combination_context'] = 'Der Kontext einer Kombination kann nicht geändert werden.';
$string['error:condition_combination_invalidleaf'] = 'Eine der ausgewählten Bedingungen kann hier nicht verwendet werden (sie existiert nicht, ist selbst eine Kombination, ist diese Bedingung oder gehört zu einem anderen Kontext).';
$string['error:condition_combination_nogroup'] = 'Mindestens eine Gruppe mit mindestens einer Bedingung ist erforderlich.';
$string['error:condition_combination_strictorderor'] = 'Die Reihenfolge der Gruppen kann nur erzwungen werden, wenn die Gruppen mit UND verknüpft sind.';
$string['error:confirmthatyouaresure'] = 'Bitte bestätigen Sie, dass Sie wissen, was Sie tun.';
$string['error:coursecategoryvaluemissing'] = 'Sie müssen hier einen Wert auswählen, da dieser als Kurskategorie für den
automatisch erstellten Moodle-Kurs benötigt wird.';
$string['error:deactivatelegacymailtemplates'] = 'Um diese Funktion zu verwenden, müssen Sie die <a href="{$a}" target="_blank">alten E-Mail-Vorlagen deaktivieren</a>.';
$string['error:enrolusersactionexceedscapacity'] = 'Die gewünschte Anzahl übersteigt die verfügbaren freien Plätze ({$a} frei).';
$string['error:enrolusersactionnotnumeric'] = 'Sie müssen eine positive Ganzzahl eingeben.';
$string['error:entervalue'] = 'Sie müssen hier einen Wert eingeben.';
$string['error:failedtosendconfirmation'] = 'Folgender User hat kein Bestätigungsmail erhalten
Die Buchung wurde erfolgreich durchgeführt, das Senden des Bestätigungsmails ist aber fehlgeschlagen.
Buchungsstatus: {$a->status}
User:   {$a->participant}
Gebuchte Buchungsoption: {$a->title}
Kurstermin: {$a->date}
Link: {$a->bookinglink}
';
$string['error:formcapabilitymissing'] = 'Ihnen fehlt die Berechtigung, um dieses Formular zu bearbeiten. Benötigt wird eine der Berechtigungen mod/booking:expertoptionform oder mod/booking:reducedoptionform1-5, oder in den Booking-Einstellungen muss ein Ersatzformular festgelegt werden ("Ersatzformular für Nutzer:innen ohne Berechtigung für ein Buchungsoptionsformular"). Bitte wenden Sie sich an einen Administrator.';
$string['error:identifierexists'] = 'Wählen Sie einen anderen Identifikator. Dieser existiert bereits.';
$string['error:installmentdatefieldcondition'] = 'Das Datumsfeld "Ratenzahlung" kann nur in Kombination mit der Bedingung "Wähle Nutzer:in, die Ratenzahlung zu leisten hat" gewählt werden.';
$string['error:invalidcmid'] = 'Der Bericht kann nicht geöffnet werden, weil keine gültige Kursmodul-ID (cmid) übergeben wurde. Die cmid muss auf eine Buchungsinstanz verweisen!';
$string['error:invalidredirecturl'] = 'Die URL scheint ungültig zu sein. Bitte kontaktieren Sie eine:n Entwickler:in.';
$string['error:limitfactornotbetween1and2'] = 'Sie müssen einen Wert zwischen 0 und 2 eingeben. Um das Buchungslimit z.B. um 20% zu erhöhen,
 geben Sie den Wert 1,2 ein.';
$string['error:missingblockinglabel'] = 'Geben Sie die Nachricht ein, die angezeigt werden soll, wenn Buchungen blockiert werden.';
$string['error:missingcapability'] = 'Erforderliche Berechtigung fehlt. Bitte wenden Sie sich an einen Administrator.';
$string['error:missingteacherid'] = 'Fehler: Report kann nicht geladen werden, da die teacherid fehlt.';
$string['error:mustnotbeempty'] = 'Darf nicht leer sein.';
$string['error:negativevaluenotallowed'] = 'Bitte einen positiven Wert eingeben.';
$string['error:newcoursecategorycfieldmissing'] = 'Sie müssen zuerst ein <a href="{$a->bookingcustomfieldsurl}"
 target="_blank">benutzerdefiniertes Buchungsoptionsfeld</a> erstellen, das für die Kurskategorien für automatisch
 erstellte Kurse verwendet wird. Stellen Sie sicher, dass Sie dieses Feld
 auch in den <a href="{$a->settingsurl}" target="_blank">Plugin-Einstellungen des Buchungsmoduls</a> ausgewählt haben.';
$string['error:nocapabilityforsiteevents'] = 'Sie dürfen Buchungsoptionen nicht als Website-Termine hinzufügen (Berechtigung mod/booking:createcalendarsiteevents fehlt). Bitte wählen Sie "Kurs-Termin" oder "Nicht hinzufügen".';
$string['error:noendtagfound'] = 'Beenden Sie den begonnenen Placeholder-Abschnitt "{$a}" durch einen Backslash ("/").';
$string['error:nofieldchosen'] = 'Sie müssen ein Feld auswählen.';
$string['error:nooptionformprofile'] = 'Sie haben kein Formular-Profil für Buchungsoptionen (mod/booking:expertoptionform oder eine der reduzierten Formular-Capabilities), daher kann keine Buchungsoption gespeichert werden. Bitte kontaktieren Sie Ihre Administration.';
$string['error:optionidlostinsave'] = 'Das Speichern der Buchungsoption {$a} wurde abgebrochen: Die Options-ID hat die Speicher-Pipeline nicht überlebt (vermutlich ein fehlkonfiguriertes Formular-Profil ohne das ID-Feld). Es wurde nichts gespeichert.';
$string['error:optionnotinthisinstance'] = 'Die Buchungsoption (ID: {$a->optionid}) gehört nicht zur angegebenen Buchungsinstanz (cmid: {$a->cmid}).';
$string['error:percentageavailableplaces'] = 'Geben Sie einen gültigen Prozentsatz zwischen 0 und 100 an (ohne %-Zeichen!).';
$string['error:pricefactornotbetween0and1'] = 'Sie müssen einen Wert zwischen 0 und 1 eingeben. Um die Preise z.B. um 10% zu reduzieren,
 geben Sie den Wert 0,9 ein.';
$string['error:pricemissing'] = 'Bitte geben Sie einen Preis ein.';
$string['error:reasonfordeduction'] = 'Geben Sie einen Grund für den Abzug an.';
$string['error:reasonfornoteacher'] = 'Geben Sie einen Grund an, warum an diesem Termin kein/e Trainer:in anwesend war.';
$string['error:reasonforsubstituteteacher'] = 'Geben Sie einen Grund für die Vertretung an.';
$string['error:reasontoolong'] = 'Grund ist zu lange, geben Sie einen kürzeren Text ein.';
$string['error:ruleactionsendcopynotpossible'] = 'Für das gewählte Ereignis kann leider keine E-Mail-Kopie versendet werden.';
$string['error:selectonlyonerow'] = 'Bitte wählen Sie genau eine Zeile für diese Aktion aus.';
$string['error:selflearningcourseallowsnodates'] = 'Buchungsoptionen vom Typ "{$a}" dürfen keine Termine haben. Bitte löschen Sie alle Termine bevor Sie speichern.';
$string['error:semestermissingbutcanceldependentonsemester'] = 'Die Einstellung zur Berechnung der
Stornierungsfrist ab Semesterbeginn ist aktiv, aber das Semester fehlt!';
$string['error:slotbookingallowsnodates'] = 'Bei Slot-Buchungen sind Termine nur erlaubt, wenn der Slot-Typ "{$a}" ist. Bitte löschen Sie alle Termine oder wechseln Sie den Slot-Typ.';
$string['error:taskalreadystarted'] = 'Sie haben bereits einen Task gestartet!';
$string['error:templatenamereq'] = 'Sie müssen entweder einen Buchungsoptionsnamen oder einen Vorlagennamen angeben.';
$string['error:tousepriceinstallshoppingcart'] = 'Sie müssen das Warenkorb-Plugin (local_shopping_cart) installieren,
wenn Sie möchten, dass Benutzer etwas kaufen können, das einen Preis hat.';
$string['error:wrongpagenumberforprebookingpage'] = 'Die Seitenzahl für die Vorbuchungsseite ist ungültig.';
$string['error:wrongteacherid'] = 'Fehler: Für die angegebene "teacherid" wurde kein:e Nutzer:in gefunden.';
$string['error_duplicatekey'] = 'Dieser gespeicherte Wert wird mehr als einmal verwendet. Jede Option benötigt einen eindeutigen Wert.';
$string['error_invalidshortname'] = 'Der Kurzname darf nur Kleinbuchstaben, Ziffern und Unterstriche enthalten.';
$string['error_nestedparent'] = 'Es ist nur eine Hierarchieebene erlaubt. Das ausgewählte übergeordnete Element ist bereits ein untergeordnetes Element und kann daher keine eigenen Unterelemente haben.';
$string['error_nofieldselected'] = 'Bitte wählen Sie ein benutzerdefiniertes Feld zur Verwaltung aus.';
$string['error_nomanageablefields'] = 'Es wurden noch keine benutzerdefinierten Buchungsfelder vom Typ dynamisches Dropdown (dynamicformat) gefunden. Erstellen Sie unten eines.';
$string['error_notbookingfield'] = 'Das ausgewählte Feld ist kein benutzerdefiniertes Feld einer mod_booking-Option.';
$string['error_notdynamicfield'] = 'Das ausgewählte Feld ist kein dynamisches Dropdown-Feld (dynamicformat).';
$string['error_shortnameexists'] = 'Ein benutzerdefiniertes Buchungsfeld mit diesem Kurznamen existiert bereits.';
$string['error_unknownparent'] = 'Das ausgewählte übergeordnete Element existiert nicht.';
$string['errorcreationofoptionwentwrong'] = 'Fehler beim Erstellen der Option.';
$string['errorduplicatepricecategoryidentifier'] = 'Identifikatoren von Preiskategorien müssen eindeutig sein.';
$string['errorduplicatepricecategoryname'] = 'Namen von Preiskategorien müssen eindeutig sein.';
$string['errorduplicatepricecatsortorder'] = 'Sortierreihenfolge muss eindeutig sein.';
$string['errorduplicatesemesteridentifier'] = 'Der Semesteridentifikator muss eindeutig sein.';
$string['errorduplicatesemestername'] = 'Der Name des Semesters muss eindeutig sein.';
$string['erroremptycustomfieldname'] = 'Name des Felds darf nicht leer sein.';
$string['erroremptycustomfieldvalue'] = 'Wert des Felds darf nicht leer sein.';
$string['erroremptypricecategoryidentifier'] = 'Identifikator der Preiskategorie darf nicht leer sein.';
$string['erroremptypricecategoryname'] = 'Name der Preiskategorie darf nicht leer sein.';
$string['erroremptysemesteridentifier'] = 'Identifikator des Semesters fehlt.';
$string['erroremptysemestername'] = 'Name des Semesters wurde nicht angegeben.';
$string['errorholidayend'] = 'Ferienende darf nicht vor dem Ferienbeginn liegen.';
$string['errorholidaystart'] = 'Ferienbeginn darf nicht nach dem Ferienende liegen.';
$string['errorloadingtemplate'] = 'Fehler beim Laden der Vorlage.';
$string['errorloadinguserdata'] = 'Fehler beim Laden der Benutzerdaten.';
$string['errormultibooking'] = 'Beim Buchen der Wahlfächer ist ein Fehler aufgetreten.';
$string['errornorighttoaccessthisform'] = 'Sie sind nicht berechtigt, auf dieses Formular zuzugreifen.';
$string['erroronsetdata'] = 'Fehler bei set_data.';
$string['erroroptiondateend'] = 'Terminende muss nach dem Terminbeginn liegen.';
$string['erroroptiondatestart'] = 'Terminbeginn muss vor dem Terminende liegen.';
$string['errorpagination'] = 'Geben Sie ein Zahl ein, die größer als 0 ist';
$string['errorpricecategoryidentifierdefaultnotallowed'] = 'Der Identifikator "default" ist für die erste Preiskategorie reserviert.';
$string['errorpricecategoryidentifiermustbedefault'] = 'Der Identifikator "default" muss für die erste Preiskategorie verwendet werden.';
$string['errorsemesterend'] = 'Semesterende muss nach dem Semesterstart sein.';
$string['errorsemesterstart'] = 'Semesterstart muss vor dem Semesterende sein.';
$string['errortoomanydecimals'] = 'Sie können maximal 2 Nachkommastellen angeben.';
$string['errorupdateofoptionwentwrong'] = 'Fehler beim Aktualisieren der Option.';
$string['errorusernotfound'] = 'Fehler: Der Veranstalter mit der ID "{$a}" wurde nicht gefunden.';
$string['ersaverelationsforoptiondates'] = 'Entität auch für jeden Termin speichern';
$string['eventalreadyover'] = 'Diese Veranstaltung ist bereits vorüber.';
$string['eventbulkcheckblocked'] = 'Regel-Mail von der Massenversand-Prüfung zurückgestellt';
$string['eventbulkcheckdismissed'] = 'Zurückgestellte Regel-Mails gelöscht';
$string['eventbulkcheckreleased'] = 'Zurückgestellte Regel-Mails freigegeben';
$string['eventdesc:bookinganswercancelled'] = 'Nutzer:in "{$a->user}" hat Nutzer:in "{$a->relateduser}" aus "{$a->title}" storniert.';
$string['eventdesc:bookinganswercancelledself'] = 'Nutzer:in "{$a->user}" hat "{$a->title}" storniert.';
$string['eventdesc:bookinganswercustomformconditionsdeleted'] = 'Nutzer:in "{$a->user}" hat die Daten zu Customform Bedingungen von {$a->relateduser} der Buchungsantwort mit ID "{$a->bookinganswerid}" gelöscht.';
$string['eventdesc:bookinganswerupdated'] = 'Nutzer:in "{$a->user}" hat bei "{$a->title}" Werte der Spalte "{$a->column}" geändert.';
$string['eventdescription'] = "Beschreibung des Events";
$string['eventduration'] = 'Dauer';
$string['eventpoints'] = 'Punkte';
$string['eventreportviewed'] = 'Report angesehen';
$string['eventselectusersuseradded'] = 'Benutzer:in zu "Nur bestimmte Benutzer:in(nen) dürfen buchen" hinzugefügt';
$string['eventselectusersuserremoved'] = 'Benutzer:in nach der Buchung aus "Nur bestimmte Benutzer:in(nen) dürfen buchen" entfernt';
$string['eventslist'] = 'Letzte Bearbeitungen';
$string['eventslogtimefilter'] = 'Letzte Bearbeitungen zeitlich begrenzen';
$string['eventslogtimefilter_desc'] = 'Nur Änderungsprotokoll-Einträge ("Zeige die letzten Bearbeitungen") in den Bearbeitungsformularen anzeigen, die neuer als der gewählte Zeitraum sind. Eine Begrenzung verbessert die Ladezeit der Formulare auf großen Instanzen.';
$string['eventslogtimefilterhint'] = 'Um die Ladezeit zu verbessern, zeigt diese Liste nur die Bearbeitungen der letzten {$a->months} Monat(e). Sie können dieses Limit in den <a href="{$a->url}">Einstellungen des Buchungs-Plugins</a> ändern.';
$string['eventslogtimefiltermonths'] = 'Letzte {$a} Monat(e)';
$string['eventslogtimefilternolimit'] = 'Keine Begrenzung (alle anzeigen)';
$string['eventteacheradded'] = 'Trainer:in hinzugefügt';
$string['eventteacherremoved'] = 'Trainer:in entfernt';
$string['eventtype'] = 'Art des Ereignisses';
$string['eventtype_help'] = 'Sie können den Namen der Ereignisart manuell eingeben oder aus einer Liste von
                            früheren Ereignisarten auswählen. Sie können nur eine Ereignisart angeben. Sobald
                            Sie speichern, wird die Ereignisart zur Liste hinzugefügt.';
$string['eventuserprofilefieldchanged'] = 'Nutzerprofilfeld von gebuchter Person geändert';
$string['eventuserprofilefieldchangeddesc'] = 'Das Nutzerprofilfeld "{$a->field}" von {$a->fullname} (Nutzer-ID: {$a->relateduserid}) wurde von "{$a->oldvalue}" auf "{$a->newvalue}" geändert. Die Person ist in der Buchungsoption mit der ID {$a->optionid} gebucht oder auf der Warteliste.';
$string['eventuserprofilefieldsupdated'] = 'Nutzerprofil aktualisiert';
$string['excelfile'] = 'CSV Datei mit Aktivitätsabschluss';
$string['executerestscript'] = 'REST script ausführen';
$string['executeservice'] = 'Shortcode um die Performance von Webservices zu testen.';
$string['executiontimes'] = 'Wie oft soll der Service ausgeführt werden?';
$string['existingsubscribers'] = 'Vorhandene Nutzer:innen';
$string['expired'] = 'Diese Aktivität wurde leider am {$a} beendet und steht nicht mehr zur Verfügung';
$string['extendlimitforoverbooked'] = 'Überbuchte Personen zusätzlich zu Faktor addieren';
$string['extendlimitforoverbooked_help'] = 'Wählen Sie diese Option, passiert folgendes:
    Ein Kurs hat ein Limit von 40. Er ist aber bereits mit 2 TN auf 42 TN überbucht.
    Wird auf diesen Kurs eine Limiterhöhung um beispielsweise 10% angewandt, wird das Limit auf 46 erhöht (40 + 4 (10%) + 2 (bereits überbuchte)), statt auf 44 (40+4).';
$string['facilityinfo'] = 'Sportstätteninfos';
$string['fallbackonlywhenempty'] = 'Fallback nur, wenn entsprechendes Nutzerprofilfeld leer ist';
$string['fallbackonlywhennotmatching'] = 'Fallback nur, wenn nicht übereinstimmend (auch wenn Feld leer ist)';
$string['fallbackturnedoff'] = 'Fallback deaktiviert';
$string['feedbackurl'] = 'Link zur Umfrage';
$string['feedbackurl_help'] = 'Link zu einem Feedback-Formular, das an Teilnehmer:innen gesendet werden soll.
 Verwenden Sie in E-Mails den Platzhalter <b>{pollurl}</b>.';
$string['feedbackurlteachers'] = 'Trainer:innen Umfragelink';
$string['feedbackurlteachers_help'] = 'Link zu einem Feedback-Formular, das an Trainer:innen gesendet werden soll.
Verwenden Sie in E-Mails den Platzhalter <b>{pollurlteachers}</b>.';
$string['fieldcreated'] = 'Dynamisches Dropdown-Feld erstellt.';
$string['fieldnamesdontmatch'] = 'Die importierten Spaltennamen entsprechen nicht der Vorgabe.';
$string['fieldofstudycohortoptions'] = "Shortcode um alle Buchungsoptionen eines Studiengangs anzuzeigen.
 Wird dadurch definiert, dass die Nutzer:innen in allen Kursen in die Gruppe mit dem gleichen Namen
 eingeschrieben sind. Buchungsoptionen werden über das 'recommendedin' customfield zugeordnet.";
$string['fieldofstudyoptions'] = "Shortcode um alle Buchungsoptionen eines Studiengangs anzuzeigen.
 Ein Studientgang wird über die gemeinsame Einschreibung über eine globale Gruppe definiert.
 Außerdem muss in der angezeigten Buchungsoption in der Buchungsvoraussetzung einer der betroffenen
 Kurse ausgewählt sein.";
$string['fillinatleastoneoption'] = 'Geben Sie mindestens 2 mögliche Buchungen an.';
$string['filter:completeddateyears'] = 'Abschlussdatum (letzte X Jahre)';
$string['filter:timemodifiedyears'] = 'Änderungszeitpunkt (letzte X Jahre)';
$string['filter_userprofilefield'] = 'Nutzerprofilfeld';
$string['filter_userprofilefield_field'] = 'Name des Profilfeldes';
$string['filter_userprofilefield_value'] = 'Erforderlicher Wert';
$string['filteravailalbetobook'] = 'Verfügbar zur Buchung';
$string['filterbookablestartingsoon'] = 'Restplatzbörse';
$string['filterbookingavailability'] = 'Buchungsverfügbarkeit';
$string['filterbtn'] = 'Filtern';
$string['filterenddate'] = 'Bis';
$string['filterfullybooked'] = 'Ausgebucht';
$string['filterstartdate'] = 'Von';
$string['firstname'] = "Vorname";
$string['firstnamerelated'] = "Vorname der betroffenen Person";
$string['forcessubscribe'] = 'Für diese Aktivität wurde die Abo-Pflicht aktiviert. Alle infrage kommenden Nutzer/innen sind automatisch angemeldet und können sich nicht selbst abmelden.';
$string['forcourse'] = 'für Kurs';
$string['format'] = 'Format';
$string['formconfig'] = 'Anzeige, welches Formular verwendet wird';
$string['formmeasurementheading'] = 'Messungen vom Shortcode {$a}';
$string['formmeasurementsheading'] = 'Einzelne Messung.';
$string['formtype'] = "Formulartyp";
$string['friday'] = 'Freitag';
$string['from'] = 'Ab';
$string['full'] = 'Ausgebucht';
$string['fullname'] = 'Voller Name';
$string['fulltextsearchcolumns'] = 'Spalten, die zur Volltextsuche hinzugefügt werden';
$string['fulltextsearchcolumns_help'] = 'Wählen Sie zusätzliche Spalten von Buchungsoptionen und benutzerdefinierte Buchungsfelder aus, die von der Volltextsuche der Buchungsoptionen-Tabelle durchsucht werden.';
$string['fullwaitinglist'] = 'Volle Warteliste';
$string['fullybooked'] = 'Ausgebucht';
$string['general'] = 'Allgemein';
$string['generalsettings'] = 'Allgemeine Einstellungen';
$string['generaterecnum'] = "Eintragsnummern erstellen";
$string['generaterecnumareyousure'] = "Neue Nummern erstellen und die alten verwerfen!";
$string['generaterecnumnotification'] = "Neue Nummern erfolgreich erstellt.";
$string['global'] = 'Global';
$string['globalactivitycompletiontext'] = 'Nachricht an Nutzer/in, wenn Buchungsoption abgeschlossen ist (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalbookedtext'] = 'Buchungsbestätigung (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalbookingchangedtext'] = 'Benachrichtigung bei Änderungen an der Buchung (geht nur an User, die bereits gebucht haben). Verwenden Sie den Platzhalter {changes} um die Änderungen anzuzeigen. 0 eingeben um Änderungsbenachrichtigungen auszuschalten. (Globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalcurrency'] = 'Währung';
$string['globalcurrencydesc'] = 'Wählen Sie die Währung für Preise von Buchungsoptionen aus';
$string['globaldeletedtext'] = 'Stornierungsbenachrichtigung (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalmailtemplates'] = 'Veraltete Mailvorlagen <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalmailtemplates_desc'] = 'Nach der Aktivierung können Sie in den Einstellungen jeder beliebigen Buchungsinstanz die Quelle der Mailvorlagen auf global setzen.';
$string['globalnotifyemail'] = 'Teilnehmer:innen-Benachrichtigung vor dem Beginn (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalnotifyemailteachers'] = 'Trainer:innen-Benachrichtigung vor dem Beginn (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalpollurlteacherstext'] = 'Link zum Absender der Umfrage für Trainer:innen (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalpollurltext'] = 'Umfragelink versenden (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalsearchcustomfields'] = 'Zu indizierende benutzerdefinierte Felder';
$string['globalsearchcustomfields_desc'] = 'Es werden nur die ausgewählten benutzerdefinierten Felder indiziert. Ohne Auswahl werden alle benutzerdefinierten Felder indiziert, die für alle sichtbar sind.';
$string['globalsearchinvisible:never'] = 'Nie indizieren';
$string['globalsearchinvisible:restrict'] = 'Indizieren, aber nur jenen Nutzer/innen anzeigen, die unsichtbare Buchungsoptionen sehen dürfen';
$string['globalsearchinvisibleoptions'] = 'Unsichtbare Buchungsoptionen';
$string['globalsearchinvisibleoptions_desc'] = 'Wie die globale Suche mit Buchungsoptionen umgeht, die auf unsichtbar gestellt sind.';
$string['globalsearchsettings'] = 'Globale Suche';
$string['globalsearchsettings_desc'] = 'Legt fest, welche Inhalte einer Buchungsoption von der globalen Suche von Moodle indiziert werden. Ob ein Suchbereich überhaupt verwendet wird, wird auf der Seite "Suchbereiche" in der Website-Administration entschieden. Die globale Suche liefert nur angemeldeten Nutzer/innen Ergebnisse; öffentlich sichtbare Katalogseiten sind ein eigener Mechanismus.';
$string['globalsearchsource:annotation'] = 'Interne Anmerkung';
$string['globalsearchsource:attachments'] = 'Angehängte Dateien';
$string['globalsearchsource:certificate'] = 'Name der Zertifikatsvorlage';
$string['globalsearchsource:competencies'] = 'Kompetenzen';
$string['globalsearchsource:customfields'] = 'Benutzerdefinierte Felder';
$string['globalsearchsource:dayofweektime'] = 'Wochentag und Uhrzeit';
$string['globalsearchsource:description'] = 'Beschreibung';
$string['globalsearchsource:entities'] = 'Entitäten';
$string['globalsearchsource:identifier'] = 'Identifikator';
$string['globalsearchsource:linkedcourse'] = 'Name des verknüpften Moodle-Kurses';
$string['globalsearchsource:location'] = 'Ort, Institution und Adresse';
$string['globalsearchsource:teachers'] = 'Trainer/innen';
$string['globalsearchsources'] = 'Inhalte der Buchungsoption';
$string['globalsearchsources_desc'] = 'Diese Quellen fließen in das Suchdokument einer Buchungsoption ein. Benutzerdefinierte Felder, die nicht für alle sichtbar sind, werden nie indiziert.';
$string['globalstatuschangetext'] = 'Benachrichtigung über Statusänderung (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globaluserleave'] = 'Nutzer/in hat Buchung storniert (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['globalwaitingtext'] = 'Wartelistenbestätigung (globale Vorlage) <span class="badge bg-warning"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Veraltet</span>';
$string['gotobooking'] = '&lt;&lt; Zu den Buchungen';
$string['gotobookingoption'] = "Buchungslink";
$string['gotobookingoptionlink'] = '{$a}';
$string['gotomanageresponses'] = '&lt;&lt; Buchungen verwalten';
$string['gotomoodlecourse'] = 'Zum Moodle-Kurs';
$string['groupdeleted'] = 'Diese Buchung erstellt automatisch Gruppen im Zielkurs. Aber die Gruppe wurde im Zielkurs manuell gelöscht. Aktivieren Sie folgende Checkbox, um die Gruppe erneut zu erstellen';
$string['groupexists'] = 'Die Gruppe existiert bereits im Zielkurs. Bitte verwenden Sie einen anderen Namen für die Buchungsoption';
$string['groupid'] = 'Gruppe';
$string['groupiddisplay'] = 'Gruppe';
$string['groupiddisplay_help'] = '<i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;Bei Buchung werden Nutzer:innen automatisch in diese Kurs-Gruppe eingeschrieben<span class="text-small"></span>';
$string['groupname'] = 'Gruppenname';
$string['h'] = ' Uhr';
$string['hascapability'] = 'Außer mit dieser Fähikgeit';
$string['headerform'] = 'Bitte auswählen';
$string['helptext:emailsettings'] = '<div class="alert alert-warning style="margin-left: 200px;">
<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
<span>&nbsp;Veraltete Funktion, bitte migrieren Sie ihre Vorlagen und Einstellungen zu <a href="{$a}">Buchungs Regeln</a></span>!
</div>';
$string['helptext:placeholders'] = '<div class="alert alert-info" style="margin-left: 200px;">
<a data-toggle="collapse" data-bs-toggle="collapse" href="#collapsePlaceholdersHelptext" role="button" aria-expanded="false" aria-controls="collapsePlaceholdersHelptext">
  <i class="fa fa-question-circle" aria-hidden="true"></i><span>&nbsp;{Platzhalter} anzeigen, die Sie in Ihren E-Mails verwenden können.</span>
</a>
</div>
<div class="collapse" id="collapsePlaceholdersHelptext">
  <div class="card card-body mb-3">
    {$a}
  </div>
</div>';
$string['hidedescription'] = 'Beschreibung verstecken';
$string['hidelistoncoursepage'] = 'Nein, Extra-Info nicht auf Kursseite anzeigen (Standard)';
$string['hidetimezonesindates'] = 'Zeitzonen in Datumsangaben ausblenden';
$string['hidetimezonesindates_desc'] = 'Normalerweise wird an dargestellte Termine eine Zeitzonen-Abkürzung (z.B. "(EDT)") angehängt,
 wenn die Zeitzone einer Nutzerin/eines Nutzers von der Zeitzone der Website abweicht. Aktivieren Sie diese Einstellung, wenn in vom
 Buchungsplugin dargestellten Terminen niemals Zeitzonen angezeigt werden sollen, z.B. in den Datums-Platzhaltern
 ({dates}, {datesandentities}, {datescompact}, {startdate}, {starttime}, {enddate}, {endtime}).';
$string['holiday'] = "Ferien / Feiertag(e)";
$string['holidayend'] = 'Ende';
$string['holidayendactive'] = 'Ende nicht am selben Tag';
$string['holidayname'] = "Name (optional)";
$string['holidays'] = "Ferien und Feiertage";
$string['holidaystart'] = 'Feiertag / Beginn';
$string['hours'] = '{$a} Stunden';
$string['howmanytimestorepeat'] = 'Anzahl an Wiederholungen';
$string['howmanyusers'] = 'Beschränkungen';
$string['howoftentorepeat'] = 'Intervall der Wiederholungen';
$string['icalcfg'] = 'Kalender-Einstellungen und iCal-Attachments';
$string['icalcfgdesc'] = 'Einstellungen für die Einträge im Moodle-Kalender und iCal-Dateien, die an E-Mails angehängt werden können. Mit iCal-Dateien können Termine zum persönlichen Kalender hinzugefügt werden.';
$string['icaldescriptionfield'] = 'Benutzerdefiniertes Feld für die iCal-Beschreibung';
$string['icaldescriptionfielddesc'] = 'Wählen Sie ein benutzerdefiniertes Feld aus, das für die Beschreibung in der iCal-Datei verwendet wird.<br>
Sie können Platzhalter wie {title} oder {description} im Standardwert des benutzerdefinierten Feldes (oder als individuelle Werte auf Buchungsoptionsebene) verwenden.<br>
<span class="text-danger"><b>Achtung:</b> Stellen Sie sicher, dass Sie einen guten <b>Standardwert</b> für dieses benutzerdefinierte Feld setzen <b>BEVOR</b> Sie neue Optionen bearbeiten oder erstellen.</span>';
$string['icalfieldlocation'] = 'Text, der im iCal-Feld angezeigt werden soll';
$string['icalfieldlocationdesc'] = 'Wählen Sie aus der Dropdown-Liste, welcher Text für das Kalender-Feld verwendet werden soll.';
$string['icsattachementerror'] = 'Beim Versuch, die ICS-Datei in message_controller.php an die E-Mail anzuhängen, ist ein Fehler aufgetreten.';
$string['id'] = "Id";
$string['identifier'] = 'Identifikator';
$string['ifdefinedusedtomatch'] = 'Wenn angegeben findet der Abgleich über diesen Wert statt.';
$string['importaddtocalendar'] = 'Zum Moodle-Kalender hinzufügen: 0 = nicht hinzufügen, 1 = Kurs-Termin, 2 = Website-Termin (benötigt die Berechtigung mod/booking:createcalendarsiteevents)';
$string['importcolumnsinfos'] = 'Informationen zu Importfeldern:';
$string['importcoursenumber'] = 'Moodle ID Nummer eines Moodle-Kurses, in den die Buchenden eingeschrieben werden';
$string['importcourseshortname'] = 'Kurzname eines Moodle-Kurses, in den die Buchenden eingeschrieben werden';
$string['importcsv'] = 'CSV Importer';
$string['importcsvbookingoption'] = 'Buchungsoptionen via CSV-Datei importieren';
$string['importcsvtitle'] = 'CSV-Datei importieren';
$string['importdayofweek'] = 'Wochentag einer Buchungsoption, z.B. Montag';
$string['importdayofweekendtime'] = 'Endzeit eines Kurses, z.B. 12:00';
$string['importdayofweekstarttime'] = 'Anfangszeit eines Kurses, z.B. 10:00';
$string['importdayofweektime'] = 'Wochentag und Zeit einer Buchungsoption, z.B. Montag, 10:00 - 12:00';
$string['importdefault'] = 'Standardpreis einer Buchungsoption. Nur wenn der Standardpreis gesetzt ist, können weitere Preise angegeben werden. Die Spalten müssen dafür den Kurznamen der Buchungskategorien entsprechen.';
$string['importdescription'] = 'Beschreibung der Buchungsoption';
$string['importexcelbutton'] = 'Aktivitätsabschluss importieren';
$string['importexceltitle'] = 'Aktivitätsabschluss importieren';
$string['importfailed'] = 'Import fehlgeschlagen.';
$string['importfinished'] = 'Importieren beendet!';
$string['importidentifier'] = 'Einzigartiger Identifikator einer Buchungsoption';
$string['importinfo'] = 'Import info: Folgende Spalten können importiert werden (Erklärung des Spaltennamens in Klammern)';
$string['importlocation'] = 'Ort einer Buchungsoption. Wird automatisch bei 100% Übereinstimmung mit dem Klarnamen einer "Entity" (local_entities) verknüpft. Auch die ID Nummer einer Entity kann hier eingegeben werden.';
$string['importmaxanswers'] = 'Maximale Anzahl von Buchungen pro Buchungsoption';
$string['importmaxoverbooking'] = 'Maximale Anzahl an Wartelistenplätzen pro Buchungsoption';
$string['importpartial'] = 'Der CSV-Import wurde nur teilweise durchgeführt. Bei folgenden Zeilen traten Fehler auf und sie wurden nicht importiert: ';
$string['importpreview'] = 'Speichern';
$string['importpreviewlinenumber'] = 'Zeile';
$string['importpreviewreason'] = 'Grund für das Überspringen';
$string['importpreviewskipped'] = 'Zu überspringende Zeilen';
$string['importpreviewtitle'] = 'Importvorschau';
$string['importpreviewvalid'] = 'Zu importierende Zeilen';
$string['importrowsperpage'] = 'Zeilen pro Seite:';
$string['importsuccess'] = 'Import war erfolgreich. Es wurden {$a} Datensatz/Datensätze bearbeitet.';
$string['importteacheremail'] = 'E-Mail Adressen von Nutzerinnen auf der Plattform, die als Lehrer:innen in den Buchungsoptionen hinterlegt werden können. Bei mehreren e-mail Adressen Komma als Trennzeichen verwenden (aufpassen auf "Escape" bei Komma getrennten CSV!)';
$string['importtext'] = 'Titel einer Buchungsoption (Synonym zu text)';
$string['importtileprefix'] = 'Prefix (z.b. Kursnummer)';
$string['importtitle'] = 'Titel einer Buchungsoption';
$string['importuploaddatabase'] = 'Hochladen';
$string['importuseremail'] = 'E-Mail Adressen von Nutzerinnen auf der Plattform, die diese Buchungsoption gebucht haben. Bei mehreren e-mail Adressen Komma als Trennzeichen verwenden (aufpassen auf "Escape" bei Komma getrennten CSV!)';
$string['inarray'] = 'Teilnehmer:in hat einen dieser Werte (Komma getrennt)';
$string['includeteachers'] = 'Trainer:innen in Unterschriftenliste anführen';
$string['indexnumber'] = 'Nummerierung';
$string['info:teachersforoptiondates'] = 'Wechseln Sie zum <a href="{$a}" target="_self">Trainingsjournal</a>, um die Trainer:innen für spezifische Termine zu protokollieren.';
$string['infoalreadybooked'] = '<div class="infoalreadybooked"><i>Sie haben diese Option bereits gebucht.</i></div>';
$string['infonobookingoption'] = 'Um eine Buchungsoption zu erstellen, nutzen Sie den Block Einstellungen oder das Einstellungs-Icon';
$string['infotext:favoritestoggleisdisabled'] = 'Das Feature "Meine Favoriten" ist derzeit deaktiviert. Sie können es <a href="{$a}" target="_blank">hier aktivieren</a>.';
$string['infotext:installmoodlebugfix'] = 'Wunderbyte hat einen Bugfix zum Core von Moodle beigefügt. Dieser Bugfix ist in Ihrer Moodle Version noch nicht eingefügt. Sie erhalten daher an manchen Stellen Javascript Fehlermeldungen. Ab Moodle 4.1 genügt es, die laufenden Sicherheitsupdates einzuspielen.';
$string['infotext:onlyfordebugging'] = 'Diese Seite ist nur im Debug Modus verfügbar.';
$string['infotext:prolicensenecessary'] = '<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">Jetzt auf Booking PRO upgraden...</a>';
$string['infotext:prolicensenecessarytextandlink'] = 'Sie benötigen Booking PRO, um dieses Feature nutzen zu können. <a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">Get your PRO license here...</a>';
$string['infotext:scheduledmailswarning'] = 'Leeren Sie die Caches und laden Sie die Seite um den aktuellen Stand anzuzeigen. <br> Bitte beachten Sie, dass nicht alle geplanten Nachrichten tatsächlich auch gesendet werden, da hier vor dem Versand noch auf die Gültigkeit überprüft wird.';
$string['infowaitinglist'] = '<div class="infowaitinglist"><i>Sie sind auf der Warteliste für diese Option.</i></div>';
$string['installmentprice'] = 'Ratenzahlungspreis';
$string['installmoodlebugfix'] = 'Moodle update notwendig <span class="badge bg-danger text-light"><i class="fa fa-cogs" aria-hidden="true"></i> Wichtig</span>';
$string['instancename'] = "Instanzname";
$string['instancenotsavednovalidlicense'] = 'Buchung konnte nicht als Vorlage gespeichert werden.
                                                  Holen Sie sich die PRO-Version, um beliebig viele Vorlagen erstellen
                                                  zu können.';
$string['instancesuccessfullysaved'] = 'Diese Buchung wurde erfolgreich als Vorlage gespeichert.';
$string['instancetemplate'] = 'Buchungsinstanz-Vorlage';
$string['institution'] = 'Institution';
$string['institution_help'] = 'Sie können den Namen der Institution manuell eingeben oder aus einer Liste von
                            früheren Institutionen auswählen. Sie können nur eine Institution angeben. Sobald
                            Sie speichern, wird die Institution zur Liste hinzugefügt.';
$string['institutions'] = 'Institutionen';
$string['interval'] = "Interval";
$string['interval_help'] = "In Minuten. 1440 für 24h.";
$string['invaliddocumentationfile'] = 'Ungültige Dokumentationsdatei.';
$string['invalidplaceholder'] = 'Ungültiger Platzhalter.';
$string['invisible'] = 'Unsichtbar';
$string['invisibleoption'] = '<i class="fa fa-eye-slash" aria-hidden="true"></i> Unsichtbar';
$string['invisibleoption:notallowed'] = 'Sie sind nicht berechtigt, diese Buchungsoption zu sehen.';
$string['invisibleoptions'] = 'Unsichtbare Buchungsoptionen';
$string['iselective'] = 'Verwende Instanz als Wahlfach';
$string['iselective_help'] = 'Damit können Nutzer:innen gezwungen werden, mehrere Buchungen auf einmal in einer
 bestimmten Reihenfolge und in gewissen Beziehungen zueinander vorzunehmen, außerdem kann der Verbrauch von Credits erzwungen werden.';
$string['isempty'] = 'Teilnehmer:in hat keinen Wert gesetzt';
$string['isnotempty'] = 'Teilnehmer:in hat einen Wert gesetzt';
$string['issuecertificate'] = 'Zertifikat(e) generieren';
$string['issuecertificatebody'] = 'Es wird geprüft ob alle Anforderungen erfüllt sind und wenn das zutrifft, wird das Zertifikat entsprechend der Einstelungen generiert.';
$string['issuemultiplecertificates'] = 'Mehrere Zertifikate ausstellen';
$string['issuemultiplecertificates_desc'] = 'Stellt ein Zertifikat aus, immer wenn die Bedingung erfüllt ist. Wenn deaktiviert, wird pro Bedingung nur ein Zertifikat ausgestellt, auch wenn die Bedingung mehrfach erfüllt wird.';
$string['issupervisor'] = 'Ist Vorgesetzte/r';
$string['journal'] = "Buchungsjournal";
$string['json'] = "Sammelfeld für zum Speichern von Informationen";
$string['keepusersbookedonreducingmaxanswers'] = 'Benutzer:innen bei Limit-Reduktion gebucht lassen';
$string['keepusersbookedonreducingmaxanswers_desc'] = 'Benutzer:innen weiterhin im Status "gebucht" lassen,
auch wenn das Limit der verfügbaren Plätze reduziert wird. Beispiel: Ein Kurs hat 5 Plätze.
Das Limit wird auf 3 reduziert. Die 5 Nutzer:innen, die schon gebucht haben, bleiben trotzdem im Status "gebucht".';
$string['lastname'] = "Nachname";
$string['lastnamerelated'] = "Nachname der betroffenen Person";
$string['lblacceptingfrom'] = 'Bezeichnung für: Annehmen von';
$string['lblbooking'] = 'Bezeichnung für: Buchung';
$string['lblbooktootherbooking'] = 'Bezeichnung für den Button "Zu anderer Buchungsoption hinzufügen"';
$string['lblinstitution'] = 'Bezeichnung für: Institution';
$string['lbllocation'] = 'Bezeichnung für: Ort';
$string['lblname'] = 'Bezeichnung für: Name';
$string['lblnumofusers'] = 'Bezeichnung für: Nutzer:innenanzahl';
$string['lblsputtname'] = 'Alternative Bezeichnung für "Umfragelink an Trainer:innen senden" verwenden';
$string['lblsurname'] = 'Bezeichnung für: Nachname';
$string['lblteachname'] = 'Alternative Bezeichnung für "Trainer:in" verwenden';
$string['leftandrightdate'] = '{$a->leftdate} bis {$a->righttdate}';
$string['legacymailremovalacknowledged'] = 'Ich verstehe, dass die veralteten E-Mail-Vorlagen in naher Zukunft entfernt werden, und dass ich entsprechende Buchungsregeln einrichten muss, um die Funktionalität meiner E-Mail-Benachrichtigungen zu gewährleisten.';
$string['legacymailremovalacknowledged_desc'] = 'Sie verwenden noch die veralteten Legacy-E-Mail-Vorlagen. Bitte bestätigen Sie, dass Sie sich der bevorstehenden Entfernung bewusst sind und Ihre E-Mail-Vorlagen rechtzeitig zu <a href="{$a}">Buchungsregeln</a> migrieren werden.';
$string['licenseactivated'] = 'PRO-Version wurde erfolgreich aktiviert.<br>(Läuft ab am: {$a})';
$string['licenseexpired'] = 'PRO-Version ist abgelaufen ({$a}).
<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">
Erneuern Sie Ihre Lizenz
</a>, um weiterhin alle Funktionen nutzen zu können.';
$string['licenseinvalid'] = 'Ungültiger Lizenz-Schlüssel.';
$string['licensekey'] = 'PRO-Lizenz-Schlüssel';
$string['licensekeycfg'] = 'PRO-Version aktivieren';
$string['licensekeycfgdesc'] = '<div class="alert alert-warning"><i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;
<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">
Sie können die PRO-Version 30 Tage lang KOSTENLOS testen. Hier klicken für mehr Info.
</a>
</div>';
$string['licensekeycfgdesc:active'] = '<div class="alert alert-secondary"><i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;
<a href="https://showroom.wunderbyte.at/course/view.php?id=62" target="_blank">
Hier klicken um Ihre Lizenz zu erneuern, wenn sie abgelaufen ist.
</a>
</div>';
$string['licensekeydesc'] = 'Laden Sie hier einen gültigen Schlüssel hoch, um die PRO-Version zu aktivieren.';
$string['limit'] = 'Maximale Anzahl';
$string['limitanswers'] = 'Teilnehmeranzahl beschränken';
$string['limitanswers_help'] = 'Bei Änderung dieser Einstellung und vorhandenen Buchungen, werden die Buchungen für die betroffenen Nutzer:innen ohne Benachrichtigung entfernt.';
$string['limitchangestrackinginrules'] = "Reaktionen auf Änderungen in Buchungs Regeln begrenzen";
$string['limitchangestrackinginrulesdesc'] = "Wenn Sie diese Einstellung aktivieren, gilt die Reaktion auf Änderungen in Buchungs Regeln nur für die ausgewählten Felder.";
$string['limitedseats'] = 'Nur noch Plätze für {$a} Person(en)';
$string['limitfactor'] = 'Buchungslimit-Faktor';
$string['limitfactor_help'] = 'Geben Sie einen Wert an, mit dem das Buchungslimit multipliziert werden soll. Um das Buchungslimit beispielsweise um 20% zu erhöhen, geben Sie den Wert 1.2 ein. Es wird auf ganze Plätze aufgerundet. 0 bedeutet unbegrenzt.';
$string['linkbacktocourse'] = 'Link zu Buchungsoptionen';
$string['linkgotobookingoption'] = 'Buchung anzeigen: {$a}</a>';
$string['linknotavailableyet'] = 'Der Link zum Online-Meeting-Raum ist erst 15 Minuten vor dem Meeting sichtbar
und verschwindet nach Ende des Meetings wieder.';
$string['linknotvalid'] = 'Dieser Link / dieses Event ist derzeit nicht verfügbar.
Bitte probieren Sie es kurz vor Beginn noch einmal, wenn Sie dieses Event gebucht haben.';
$string['linktocalendarurltext'] = "Hier geht's zum Kalender";
$string['linktocourse'] = "Hier geht's zum Kurs";
$string['linktomoodlecourseonbookedbutton'] = 'Zeige Link auf Moodle-Kurs direkt am Buchen-Button';
$string['linktomoodlecourseonbookedbutton_desc'] = 'Statt eines extra Links auf den Moodle-Kurs wird diese Option den Buchungsbutton in einen Link auf den gebuchten Moodle-Kurs umwandeln';
$string['linktoshowroom:bookingrules'] = '<div class="alert alert-secondary"><i class="fa fa-lightbulb-o" aria-hidden="true"></i>&nbsp;
<a href="https://showroom.wunderbyte.at/course/view.php?id=70" target="_blank">
Sie möchten Buchungsregeln besser verstehen? Hier geht\'s zum Tutorial.
</a>
</div>';
$string['linktoteachersinstancereport'] = '<p><a href="{$a}" target="_self">&gt;&gt; Zum Trainer:innen-Gesamtbericht für die Buchungsinstanz</a></p>';
$string['listentoaddresschange'] = "Reagieren auf Änderungen des Ortes der Buchungsoption";
$string['listentoresponsiblepersonchange'] = "Reagieren auf Änderungen der verantwortlichen Person der Buchungsoption";
$string['listentoteacherschange'] = "Reagieren auf Änderungen des Lehrerenden der Buchungsoption";
$string['listentotextchange'] = "Reagieren auf Änderungen des Textes der Buchungsoption";
$string['listentotimestampchange'] = "Reagieren auf Änderungen der Zeitpunktes (und Tages) der Buchungsoption";
$string['listtoapprove'] = "Liste zur Genehmigung";
$string['loadfield'] = 'Feld laden';
$string['loadtemplate'] = 'Fehler beim Laden der Optionsdaten aus der ausgewählten Vorlage.';
$string['location'] = 'Ort';
$string['location_help'] = 'Sie können den Namen des Orts manuell eingeben oder aus einer Liste von
                            früheren Orten auswählen. Sie können nur einen Ort angeben. Sobald
                            Sie speichern, wird der Ort zur Liste hinzugefügt.';
$string['loginbuttonforbookingoptionscoloroptions'] = 'Stil (Farbe) des angezeigten Buttons';
$string['loginbuttonforbookingoptionscoloroptions_desc'] = 'Nutzt Bootstrap 4 Styles. Die Farben sind für die Standardanwendung.';
$string['loopprevention'] = 'Den Platzhalter {$a} hier zu verwenden führt zu einem Loop. Bitte entfernen Sie ihn.';
$string['lowerthan'] = 'ist kleiner als (Zahl)';
$string['mail'] = 'Mail';
$string['mailconfirmationsent'] = 'Sie erhalten in Kürze ein Bestätigungsmail an die in Ihrem Profil angegebene E-Mail Adresse';
$string['mailintervalwarning'] = 'Achtung, wenn Sie diese Regel später ändern, werden bereits geplante Durchführungen (die vergangene Events ausgelöst wurden) nicht mehr ausgeführt.';
$string['mailtemplatesadvanced'] = 'Erweiterte Einstelllungen für E-Mail-Vorlagen aktivieren';
$string['mailtemplatesglobal'] = 'Globale E-Mail-Vorlagen aus den Plugin-Einstellungen verwenden';
$string['mailtemplatesinstance'] = 'E-Mail-Vorlagen aus dieser Buchungsinstanz verwenden (Standard)';
$string['mailtemplatessource'] = 'Quelle von E-Mail-Vorlagen festlegen';
$string['mailtemplatessource_help'] = '<b>Achtung:</b> Wenn Sie globale E-Mail-Vorlagen wählen, werden die Instanz-spezifischen
E-Mail-Vorlagen nicht verwendet, sondern die E-Mail-Vorlagen, die in den Einstellungen des Buchungs-Plugins angelegt
wurden. <br><br>Bitte stellen Sie sicher, dass zu allen E-Mail-Typen eine Vorlage vorhanden ist.';
$string['managebookedusers_heading'] = 'Buchungen verwalten für <b>{$a->scopestring}</b>: "{$a->title}"';
$string['managebooking'] = 'Verwalten';
$string['managebookinginstancetemplates'] = 'Buchungsinstanz-Vorlagen verwalten';
$string['managecustomfieldoptions'] = 'Hierachische benutzerdefinierte Felder verwalten';
$string['managecustomfieldoptions_desc'] = 'Verwalten Sie die übergeordneten/untergeordneten Auswahllisten, die von den benutzerdefinierten Feldern für Optionen in mod_booking verwendet werden';
$string['manageoptiontemplates'] = 'Buchungsoptionsvorlagen verwalten';
$string['manageresponses'] = 'Buchungen verwalten';
$string['manageresponsesdownloadfields'] = 'Buchungen verwalten - Download (CSV, XLSX...)';
$string['manageresponsespagefields'] = 'Buchungen verwalten & Buchungstracker';
$string['mandatory'] = 'verpflichtend';
$string['matchuserprofilefield'] = "Wähle Nutzer:innen nach gleichem Wert in Buchungsoption und Profil.";
$string['maxanswers'] = 'Limit für Antworten';
$string['maxcredits'] = 'Anzahl verfügbare Credits';
$string['maxcredits_help'] = 'Sie können die maximal in dieser Buchung verfügbaren Credits angeben, die verbraucht werden können oder müssen. Für jede Buchungsoption können die entsprechenden Credits angegeben werden.';
$string['maxoptionsfromcategory'] = 'Anzahl der Buchungen pro Kategorie einschränken';
$string['maxoptionsfromcategorycount'] = 'Wieviele Buchungen sollen in der Kategorie "{$a}" pro Person maximal möglich sein? Wird auf jedes der unten angegebenen Felder angewandt. 0 bedeutet unbegrenzt.';
$string['maxoptionsfromcategorydesc'] = 'Soll es die Möglichkeit geben, dass die Anzahl der Buchungen pro in einer Kategorie eingeschränkt wird? Die genauen Einstellungen erfolgen in der Buchungs-Instanz. Falls gewünscht, speichern und im nächsten Schritt einstellen, welches Feld dafür ausgewählt werden soll.';
$string['maxoptionsfromcategoryfield'] = 'Welches Feld soll für die Einschränkungen verwendet werden?';
$string['maxoptionsfromcategoryfielddesc'] = 'Wählen Sie ein Feld, auf dessen Werte hin das Buchen multipler Optionen für die Nutzenden eingeschränkt werden kann.';
$string['maxoptionsfromcategoryvalue'] = 'Welcher Wert soll im Feld "{$a}" stehen, damit diese Beschränkung angewendet wird?';
$string['maxoptionsfrominstance'] = 'Einschränkung gilt nur für Buchungen dieser Instanz';
$string['maxoptionsstring'] = 'Sie haben bereits die maximale Anzahl an Buchungen dieses Types erreicht.';
$string['maxoptionsstringdetailed'] = 'Sie haben bereits die maximale Anzahl von {$a->max} Buchungen des Types "{$a->type}" (in Kategorie "{$a->category}") erreicht: <br> {$a->maxoptions}';
$string['maxoverbooking'] = 'Maximale Anzahl der Wartelistenplätze';
$string['maxoverbooking_help'] = 'Geben Sie "-1" ein für unbegrenzte Warteliste und "0" wenn Sie keine Warteliste erlauben möchten.';
$string['maxparticipantsnumber'] = 'Maximale Teilnehmeranzahl';
$string['maxparticipantsnumber_help'] = '"0" bedeutet unbegrenzt';
$string['maxperuser'] = 'Maximale Anzahl an Buchungen pro User';
$string['maxperuser_help'] = 'Die maximale Anzahl an Buchungen, die ein/e Nutzer/in auf einmal buchen kann.
<b>Achtung:</b> In den Booking-Plugin-Einstellungen können Sie auswählen, ob Nutzer:innen, die teilgenommen
oder abgeschlossen haben und ob Buchungsoptionen, die bereits vorbei sind, mitgezählt werden sollen oder nicht.';
$string['maxperuserdontcountcompleted'] = 'Max. Anz. Buchungen: Abgeschlossene ignorieren';
$string['maxperuserdontcountcompleted_desc'] = 'Abgeschlossene Buchungen und Teilnehmer:innen mit Anwesenheitsstatus "Teilgenommen" oder "Abgeschlossen"
bei der Berechnung der maximalen Anzahl an Buchungen nicht mitzählen';
$string['maxperuserdontcountnoshow'] = 'Max. Anz. Buchungen: Abwesende ignorieren';
$string['maxperuserdontcountnoshow_desc'] = 'Abwesende Teilnehmer:innen mit Anwesenheitsstatus "Nicht aufgetaucht"
bei der Berechnung der maximalen Anzahl an Buchungen nicht mitzählen';
$string['maxperuserdontcountpassed'] = 'Max. Anz. Buchungen: Vergangene ignorieren';
$string['maxperuserdontcountpassed_desc'] = 'Buchungen von Buchungsoptionen, die bereits vergangen sind, bei der Berechnung
der maximalen Anzahl an Buchungen nicht mitzählen';
$string['maxperuserwarning'] = 'Sie haben zur Zeit ein Limit von {$a->count}/{$a->limit} Buchungen';
$string['messagebody'] = 'Nachrichtentext';
$string['messagebutton'] = 'Nachricht';
$string['messageprovider:bookingconfirmation'] = "Buchungsbestätigungen";
$string['messageprovider:bulkchecknotification'] = 'Warnung der Massenversand-Prüfung';
$string['messageprovider:sendmessages'] = 'Kann Nachrichten schicken';
$string['messagerecipient'] = 'Empfänger:in';
$string['messagescountlabel'] = '{$a->filteredrecords} von {$a->totalrecords} Nachrichten gefunden ';
$string['messagesend'] = 'Die Nachricht wurde erfolgreich versandt.';
$string['messagesent'] = 'Nachricht gesendet';
$string['messagesubject'] = 'Betreff';
$string['messagetext'] = 'Nachricht';
$string['messagetype'] = 'Nachrichtentyp';
$string['messagetype:cancelledbyparticipant'] = 'Storniert durch Teilnehmende';
$string['messagetype:cancelledbyteacherorsystem'] = 'Storniert durch Lehrende oder System';
$string['messagetype:changenotification'] = 'Änderungsbenachrichtigung';
$string['messagetype:completed'] = 'Buchungsoption abgeschlossen';
$string['messagetype:confirmation'] = 'Buchungsbestätigung';
$string['messagetype:custommessage'] = 'Individuelle Nachricht (Buchungsregel)';
$string['messagetype:pollurlparticipant'] = 'Umfrage-Link für Teilnehmende';
$string['messagetype:pollurlteacher'] = 'Umfrage-Link für Lehrende';
$string['messagetype:reminderparticipant'] = 'Erinnerung an Teilnehmende';
$string['messagetype:reminderteacher'] = 'Erinnerung an Lehrende';
$string['messagetype:reportreminder'] = 'Erinnerung aus dem Bericht';
$string['messagetype:sessionreminder'] = 'Termin-Erinnerung';
$string['messagetype:statuschanged'] = 'Statusänderung';
$string['messagetype:unknown'] = 'Unbekannter Nachrichtentyp';
$string['messagetype:waitinglist'] = 'Wartelistenbestätigung';
$string['minanswers'] = 'Mindestteilnehmer/innenzahl';
$string['minanswers_help'] = '"0" bedeutet keine Mindestteilnehmer/innenzahl';
$string['minutes'] = '{$a} Minuten';
$string['missinghours'] = 'Fehlstunden';
$string['missinglabel'] = 'Im importierten File fehlt die verpflichtede Spalte {$a}. Daten können nicht importiert werden.';
$string['mobileappheading'] = "Mobile App";
$string['mobileappheading_desc'] = "Wählen Sie Ihre Buchungsinstanz aus, die in den verbundenen Moodle Mobile Apps angezeigt werden soll.";
$string['mobileappnobookinginstance'] = "Keine Buchungsinstanz auf Ihrer Plattform";
$string['mobileappnobookinginstance_desc'] = "Sie müssen mindestens eine Buchungsinstanz erstellen.";
$string['mobileappprice'] = 'Preis';
$string['mobileappsetinstance'] = "Buchungsinstanz";
$string['mobileappsetinstancedesc'] = "Wählen Sie die Buchungsinstanz aus, die in der mobilen App angezeigt werden soll.";
$string['mobilefieldrequired'] = 'Dieses Feld ist erforderlich';
$string['mobilenotification'] = 'Formular wurde eingereicht';
$string['mobileresetsubmission'] = 'Einreichungsformular zurücksetzen';
$string['mobilesetsubmission'] = 'Einreichen';
$string['mobilesettings'] = 'Einstellungen für die Moodle App';
$string['mobilesettings_desc'] = 'Hier können Sie besondere Einstellungen für die Moodle Mobile App treffen.';
$string['mobilesubmittedsuccess'] = 'Sie können fortfahren und den Kurs buchen';
$string['mobileviewoptionsdesc'] = 'Auswahl der möglichen Ansichten in der Mobilen-Ansicht';
$string['mobileviewoptionstext'] = 'Mobile Ansichten';
$string['mod/booking:bookanyone'] = 'JedeN buchen';
$string['mod/booking:expertoptionform'] = 'Buchungsoption für Expert:innen';
$string['mod/booking:reducedoptionform1'] = 'Buchungsoption reduziert 1';
$string['mod/booking:reducedoptionform2'] = 'Buchungsoption reduziert 2';
$string['mod/booking:reducedoptionform3'] = 'Buchungsoption reduziert 3';
$string['mod/booking:reducedoptionform4'] = 'Buchungsoption reduziert 4';
$string['mod/booking:reducedoptionform5'] = 'Buchungsoption reduziert 5';
$string['mod/booking:seepersonalteacherinformation'] = 'Detailinfos über Lehrende anzeigen';
$string['modaloptiondateformtitle'] = 'Benutzerdefinierte Termine';
$string['modified'] = 'Letzte Änderung';
$string['modulename'] = 'Buchung';
$string['modulenameplural'] = 'Buchungen';
$string['monday'] = 'Montag';
$string['movedbookinghistory'] = 'Die Buchungsoption wurde von der Buchung mit der ID: {$a->oldbooking} nach {$a->newbooking} verschoben. ';
$string['moveoption'] = 'Option verschieben';
$string['moveoption_help'] = 'Option in eine andere Buchungsaktivität verschieben';
$string['moveoptionto'] = 'Buchungsoption in andere Buchungsinstanz verschieben';
$string['multiplebookings'] = 'Erneute Buchung erlauben';
$string['multiplebookings_afterduration'] = 'Nach fester Wartezeit erlauben';
$string['multiplebookings_afterlastslot'] = 'Nach Ende des zuletzt gebuchten Slots erlauben';
$string['multiplebookings_disabled'] = 'Erneute Buchung nicht erlauben';
$string['multipledayofweektimestringshint'] = '<b>Pro Zeile</b> können Sie eine Kombination aus Wochentag und Uhrzeit angeben.<br>Beispiel: "Montag, 10:00 - 12:00" und "Dienstag, 15:00 - 16:30"';
$string['multiselect'] = 'Mehrfachauswahl';
$string['mustchooseone'] = 'Sie müssen eine Option auswählen';
$string['mustcombine'] = 'Notwendige Buchungsoptionen';
$string['mustcombine_help'] = 'Buchungsoptionen mit denen diese Buchungsoption kombiniert werden muss';
$string['mustfilloutuserinfobeforebooking'] = 'Bevor Sie buchen, füllen Sie bitte noch Ihre persönlichen Buchungsdaten aus';
$string['mustnotcombine'] = 'Ausgeschlossene Buchungsoptionen';
$string['mustnotcombine_help'] = 'Buchungsoptionen mit denen diese Buchungsoption nicht kombiniert werden kann';
$string['mybookingoptions'] = 'Meine Buchungen';
$string['mybookingsbooking'] = 'Buchung (Kurs)';
$string['mybookingsoption'] = 'Option';
$string['mycourselist'] = 'Zeige meine Buchungsoptionen';
$string['myfavorites'] = 'Meine Favoriten';
$string['myinstitution'] = 'Meine Institution';
$string['mymanagedcourselist'] = 'Zeige die Buchungsoptionen, die ich unterrichte oder für die ich Kontaktperson bin.';
$string['mytickets'] = 'Meine Tickets';
$string['myticketsnone'] = 'Sie haben noch keine Tickets.';
$string['name'] = 'Name';
$string['newcategory'] = 'Neue Kategorie erstellen';
$string['newcourse'] = 'Neuen Kurs erstellen...';
$string['newcoursecategorycfield'] = 'Benutzerdefiniertes Buchungsoptionsfeld für Kurskategorie';
$string['newcoursecategorycfielddesc'] = 'Wählen Sie ein benutzerdefiniertes Buchungsoptionsfeld, das verwendet werden soll,
 um die Kurskategorie von automatisch erstellten Kursen festzulegen. Kurse können mit dem Eintrag "Neuen Kurs erstellen..." im Menü "Einen Kurs auswählen"
 des Formulars zum Anlegen von Buchungsoptionen automatisch erstellt werden.';
$string['newfieldcategory'] = 'Kategorie';
$string['newfieldname'] = 'Feldname';
$string['newfieldshortname'] = 'Kurzname des Feldes';
$string['newfieldshortname_help'] = 'Nur Kleinbuchstaben, Ziffern und Unterstriche. Muss unter den benutzerdefinierten Buchungsfeldern eindeutig sein.';
$string['newoptiondate'] = 'Neuen Termin anlegen...';
$string['newtemplatesaved'] = 'Neue Buchungsoptionsvorlage wurde gespeichert.';
$string['next'] = 'Nächste';
$string['nextruntime'] = 'Geplant am';
$string['no'] = 'Nein';
$string['nobookinginstancesexist'] = 'Keine Buchungsinstanz vorhanden';
$string['nobookingpossible'] = 'Keine Buchung möglich.';
$string['nobookingselected'] = 'Keine Buchungsoption ausgewählt';
$string['nocancelreason'] = "Sie müssen eine Grund für die Stornierung angeben";
$string['nocapabilitytoaccesspage'] = 'Ihre Rolle verfügt nicht über die notwendige Berechtigung, um auf diese Seite zuzugreifen.';
$string['nocfnameselected'] = "Nichts ausgewählt. Tippen Sie einen neuen Namen oder wählen Sie einen aus der Liste.";
$string['nocmidselected'] = 'Keine cmid wurde ausgewählt';
$string['nocomments'] = 'Kommentare deaktiviert';
$string['noconditionselected'] = 'Keine Bedingung ausgewählt';
$string['noconfirmationworkflow'] = 'Keine Bestätigung erforderlich';
$string['nocourse'] = 'Kein Kurs für Buchungsoption ausgewählt';
$string['nocourseselected'] = 'Kein Kurs ausgewählt';
$string['nocreditsfielddefined'] = 'Es wurde kein Nutzerprofilfeld für Credits konfiguriert. Bitte kontaktieren Sie die Administration.';
$string['nodatesstring'] = "Aktuell gibt es keine Daten zu dieser Buchungsoption";
$string['nodatesstring_desc'] = "no dates";
$string['nodescriptionmaxlength'] = 'Keine maximale Länge der Beschreibung';
$string['nodirectbookingbecauseofprice'] = 'Das Buchen von anderen ist bei dieser Buchungsoption nur eingeschränkt möglich. Die Gründe dafür sind folgende:
<ul>
<li>ein Preis ist hinterlegt</li>
<li>das Shopping Cart Modul ist installiert</li>
<li>die Warteliste ist global nicht deaktiivert</li>
</ul>
Der Zweck dieses Verhaltens ist es, "gemischte" Buchungen mit und ohne Warenkorb zu verhindern. Bitte verwenden Sie die Kassierfunktion des Warenkorbs, um Benutzer:innen zu buchen.';
$string['noelement'] = "Kein Element";
$string['noeventtypeselected'] = 'Keine Ereignisart ausgewählt';
$string['nofieldchosen'] = 'Kein Feld ausgewählt';
$string['nofieldofstudyfound'] = "Es konnte keine Studienrichtung über die Globalen Gruppen herausgefunden werden.";
$string['noformlink'] = "Keine Verbindung zum Formular dieser Buchungsoption";
$string['nogrouporcohortselected'] = 'Sie müssen mindestens eine Gruppe oder globale Gruppe auswählen.';
$string['noguestchoose'] = 'Gäste dürfen keine Buchungen vornehmen';
$string['noinstitutionselected'] = 'Keine Institution ausgewählt';
$string['noitems'] = 'Es gibt keine zusätzlichen Artikel zu buchen.';
$string['nolabels'] = 'Keine Spaltennamen definiert.';
$string['nolocationselected'] = 'Kein Ort ausgewählt';
$string['nomoodlecourseconnection'] = 'Keine Verbindung zu Moodle-Kurs';
$string['nomoreseats'] = 'Es sind keine Plätze für Zusatzbuchungen mehr frei - Sie selbst haben den letzten Platz reserviert.';
$string['nooptionid'] = 'Keine Buchungsoptions-ID wurde gefunden';
$string['nooptionselected'] = 'Keine Buchungsoption ausgewählt';
$string['nooverlapblocking'] = 'Diese Option kann nicht gebucht werden, sie überlappt der/den von Ihnen gebuchten Option(en): {$a}';
$string['nooverlappingselectblocking'] = 'Buchen blockieren';
$string['nooverlappingselectinfo'] = 'Wenn diese Buchungsoption ausgewählt wird, obwohl die Zeiträume mit einer anderen überlappt, was soll passieren?';
$string['nooverlappingselectwarning'] = 'Warnung anzeigen';
$string['nooverlappingsettingcheckbox'] = 'Reagiere auf den Versuch überlappende Buchungsoptionen zu buchen';
$string['nooverlapwarning'] = 'Achtung, diese Option überlappt mit der/den von Ihnen gebuchten Option(en): {$a}';
$string['nopermissiontoaccesscontent'] = '<div class="alert alert-danger" role="alert">Sie sind nicht berechtigt, auf diese Inhalte zuzugreifen.</div>';
$string['nopermissiontoaccesspage'] = '<div class="alert alert-danger" role="alert">Sie sind nicht berechtigt, auf diese Seite zuzugreifen.</div>';
$string['nopermissiontoexecuteaction'] = '<div class="alert alert-danger" role="alert">Sie sind nicht berechtigt, diese Aktion durchzuführen.</div>';
$string['nopricecategoriesyet'] = 'Es wurden noch keine Preiskategorien angelegt.';
$string['nopricecategoryselected'] = 'Geben Sie den Namen einer neuen Preiskategorie ein';
$string['nopriceformulaset'] = 'Sie müssen zuerst eine Formel in den Buchungseinstellungen eintragen. <a href="{$a->url}" target="_blank">Formel hier bearbeiten.</a>';
$string['nopriceisset'] = 'Kein Preis für Preiskategorie {$a} vorhanden';
$string['noratings'] = 'Bewertungen deaktiviert';
$string['norestriction'] = 'Keine Einschränkung';
$string['noresultsviewable'] = 'Die Ergebnisse sind momentan nicht einsehbar';
$string['norighttoaccess'] = 'Sie sind nicht berechtigt, darauf zuzugreifen.';
$string['norighttobook'] = 'Sie haben zur Zeit keine Berechtigung Buchungen vorzunehmen. Loggen Sie sich ein, schreiben Sie sich in diesen Kurs ein oder kontaktieren Sie den/die Administrator/in.';
$string['norowsselected'] = 'Sie haben noch nichts ausgewählt. Bitte schließen Sie dieses Fenster und wählen Sie zunächst die Zeilen aus, die Sie bearbeiten möchten.';
$string['noruleselected'] = 'Keine Regeln ausgewählt';
$string['noselection'] = 'Keine Auswahl';
$string['nosemester'] = 'Kein Semester gewählt';
$string['nosubscribers'] = 'Keine Trainer:innen zugewiesen!';
$string['notallbooked'] = 'Folgende Nutzer:innen konnten aufgrund nicht mehr verfügbarer Plätze oder durch das Überschreiten des vorgegebenen Buchungslimits pro Nutzer:in nicht gebucht werden: {$a}';
$string['notallowedtobookforothers'] = 'Buchen für andere nicht erlaubt';
$string['notallowedtoconfirm'] = "Keine Berechtigung zu buchen";
$string['notanswered'] = 'Nicht beantwortet';
$string['notateacher'] = 'Die ausgewählte Person unterrichtet keine buchbaren Kurse und kann daher nicht angezeigt werden.';
$string['notbookable'] = "Nicht buchbar";
$string['notbookablecombiantion'] = 'Diese Kombination von Wahlfächern ist nicht erlaubt';
$string['notbooked'] = 'Noch nicht gebucht';
$string['notconectedbooking'] = 'Nicht vorgeschaltete Buchung';
$string['noteacherfound'] = 'Die Nutzer/in die in Zeile {$a} in der Spalte für teacher angeführt wurde, existiert nicht auf der Plattform';
$string['noteacherset'] = 'Kein/e Trainer:in';
$string['notemplate'] = 'Nicht als Vorlage benutzen';
$string['notemplateyet'] = 'Es gibt noch kein Template';
$string['notenoughcredits'] = 'Sie haben nicht genügend Credits.';
$string['notenoughcreditsforslots'] = 'Nicht genügend Credits: {$a->slots} Slot(s) kosten {$a->required} Credit(s). Ihre Credits: {$a->available}.';
$string['notenoughcreditstobook'] = 'Nicht genug Credit um zu buchen';
$string['notes'] = 'Anmerkungen';
$string['notesedited'] = 'Anmerkungen bearbeitet';
$string['noteseditedhistory'] = 'Die Anmerkungen wurden von "{$a->notesold}" zu "{$a->notesnew}" geändert.';
$string['noteseditedinfo'] = 'Die Anmerkungen von {$a->relateduser} wurden von "{$a->notesold}" zu "{$a->notesnew}" geändert.';
$string['notfullwaitinglist'] = 'Nicht volle Warteliste';
$string['notfullybooked'] = 'Nicht ausgebucht';
$string['noticketselected'] = 'Kein Ticket-Design ausgewählt';
$string['notificationlist'] = 'Benachrichtigungsliste';
$string['notificationlistdesc'] = 'Wenn es bei einer Buchungsoption keine verfügbaren Plätze mehr gibt,
 können sich Teilnehmer:innen registrieren lassen, um eine Benachrichtigung zu erhalten, sobald wieder
 Plätze verfügbar sind.';
$string['notificationtext'] = 'Benachrichtigungstext';
$string['notifyemail'] = 'Teilnehmer:innen-Benachrichtigung vor dem Beginn';
$string['notifyemailmessage'] = 'Ihre Buchung startet demnächst:
{$a->bookingdetails}
Name:   {$a->participant}
Um eine Übersicht über alle Buchungen zu erhalten, klicken Sie auf den folgenden Link:
{$a->bookinglink}
Hier geht\'s zum Kurs:  {$a->courselink}
';
$string['notifyemailsubject'] = 'Ihre Buchung startet demnächst';
$string['notifyemailteachers'] = 'Trainer:innen-Benachrichtigung vor dem Beginn';
$string['notifyemailteachersmessage'] = 'Ihre Buchung startet demnächst:
{$a->bookingdetails}
Sie haben <b>{$a->numberparticipants} gebuchte Teilnehmer:innen</b> und <b>{$a->numberwaitinglist} Personen auf der Warteliste</b>.
Um eine Übersicht über alle Buchungen zu erhalten, klicken Sie auf den folgenden Link:
{$a->bookinglink}
Hier geht\'s zum Kurs:  {$a->courselink}
';
$string['notifyemailteacherssubject'] = 'Ihre Buchung startet demnächst';
$string['notifyme'] = 'Benachrichtigen wenn frei';
$string['notifymelistdeleted'] = 'Nutzer:in von der Benachrichtigungsliste gelöscht';
$string['notinarray'] = 'Teilnehmer:in hat keinen dieser Werte (Komma getrennt)';
$string['notopenyet'] = 'Diese Aktivität ist bis {$a} nicht verfügbar';
$string['notstarted'] = 'Noch nicht begonnen';
$string['nouserfound'] = 'Kein/e Benutzer:in gefunden: ';
$string['nousers'] = 'Keine Benutzer:innen!';
$string['novalidtitlefound'] = 'Kein gültiger Titel gefunden';
$string['numberofinstallment'] = 'Anzahl Ratenzahlung';
$string['numberofinstallmentstring'] = '{$a}. Ratenzahlung';
$string['numberparticipants'] = "Max buchbar";
$string['numberrows'] = 'Zeilen nummerieren';
$string['numberrowsdesc'] = 'Nummerierung der Zeilen in der Unterschriftenliste aktivieren. Die Nummer wird links des Namens dargestellt';
$string['numberwaitinglist'] = "Max auf Warteliste";
$string['numgenerator'] = 'Automatische Seitennummerierung aktivieren?';
$string['numrec'] = "Eintragsnummer.";
$string['off'] = "Aus";
$string['on'] = "An";
$string['onecohortmustbefound'] = 'Zumindest eine dieser globalen Gruppen muss zutreffen';
$string['onecompetencymustbefound'] = 'Nutzer:in muss mind. eine dieser Kompetenzen haben';
$string['onecoursemustbefound'] = 'Zumindest einer dieser Kurse muss gebucht sein';
$string['oneoptionmustbebooked'] = 'Zumindest eine der ausgewählten Buchungsoptionen muss gebucht sein';
$string['onlineoptiondate'] = 'Findet online statt';
$string['onlyaddactionsonsavedoption'] = "Aktionen nach der Buchung könnnen nur zu schon gespeicherte Optionen hinzugefügt werden.";
$string['onlyaddentitiesonsavedsubbooking'] = "Sie müssen diese neue zusätzliche Buchungsoption speichern, bevor sie Entities hinzufügen können.";
$string['onlyaddsubbookingsonsavedoption'] = "Sie müssen diese neue Buchungsoption speichern, bevor sie Unterbuchungen hinzufügen können.";
$string['onlythisbookingoption'] = 'Nur diese Buchungsoption';
$string['onlyusersfrominstitution'] = 'Sie können nur Nutzerinnen von dieser Instition hinzufügen: {$a}';
$string['onwaitinglist'] = 'Sie sind auf der Warteliste';
$string['openbookingdetailinsametab'] = 'Verhalten beim Klick auf den Titel einer Buchungsoption';
$string['openbookingdetailinsametab_desc'] = 'Wählen Sie, wie die Detailansicht geöffnet wird, wenn eine/ein NutzerIn in der Kursliste auf den Titel einer Buchungsoption klickt.';
$string['openbookingdetailinsametabnewwindow'] = 'In einem neuen Fenster öffnen';
$string['openbookingdetailinsametabnolink'] = 'Nur Text anzeigen, kein Link';
$string['openbookingdetailinsametabsamewindow'] = 'Im gleichen Fenster öffnen';
$string['openformat'] = 'offenes Format';
$string['optional'] = 'optional';
$string['optionannotation'] = 'Interne Anmerkung';
$string['optionannotation_help'] = 'Fügen Sie interne Notizen bzw. Anmerkungen hinzu. Diese werden NUR in DIESEM Formular und sonst nirgendwo angezeigt.';
$string['optionattachmentspublic'] = 'Anhänge von Buchungsoptionen ohne Anmeldung';
$string['optionattachmentspublic_desc'] = 'Wenn diese Einstellung aktiv ist, können die Dateianhänge von Buchungsoptionen von allen heruntergeladen werden, die den Link kennen, auch ohne Anmeldung. Verwenden Sie das, wenn die Anhänge öffentliches Material Ihres Katalogs sind. Ist die Einstellung nicht aktiv, werden die Anhänge nur an angemeldete Nutzer:innen ausgeliefert, die die Buchungsinstanz ansehen dürfen. Bilder von Buchungsoptionen sind immer öffentlich.';
$string['optionbookablebody'] = 'Sie können {$a->title} ab sofort wieder buchen. Klicken Sie <a href="{$a->url}">hier</a>, um direkt zur Buchungsoption zu gelangen.<br><br>
(Sie erhalten diese Nachricht, da Sie bei der Buchungsoption auf den Benachrichtigungs-Button geklickt haben.)<br><br>
<a href="{$a->unsubscribelink}">Von Erinnerungs-E-Mails für "{$a->title}" abmelden.</a>';
$string['optionbookabletitle'] = '{$a->title} wieder buchbar';
$string['optiondate'] = 'Termin';
$string['optiondateend'] = 'Ende';
$string['optiondatefromevent'] = 'Wenn das sich das Ereignis auf einen bestimmten Termin bezieht, können Sie diesen Platzhalter verwenden, um ihn anzuzeigen.';
$string['optiondates'] = 'Termine';
$string['optiondatesmanager'] = 'Termine verwalten';
$string['optiondatesmessage'] = 'Termin {$a->number}: {$a->date} <br> Von: {$a->starttime} <br> Bis: {$a->endtime}';
$string['optiondatessuccessfullydelete'] = "Termin wurde gelöscht";
$string['optiondatessuccessfullysaved'] = "Termin wurde bearbeitet";
$string['optiondatestart'] = 'Beginn';
$string['optiondatesteacheradded'] = 'Trainer:in wurde zu Einzeltermin hinzugefügt';
$string['optiondatesteacherdeleted'] = 'Trainer:in wurde von Einzeltermin entfernt';
$string['optiondatesteachersreport'] = 'Vertretungen & Absagen';
$string['optiondatesteachersreport_desc'] = 'In diesem Report erhalten Sie eine Übersicht, welche:r Trainer:in an welchem Termin geleitet hat.<br>
Standardmäßig werden alle Termine mit dem/den eingestellten Trainer:innen der Buchungsoption befüllt. Sie können einzelne Termine mit Vertretungen überschreiben.';
$string['optiondatestime'] = 'Termine';
$string['optiondelete'] = 'Löschen';
$string['optionformconfig'] = 'Formulare für Buchungsoptionen anpassen (PRO)';
$string['optionformconfig:nobooking'] = 'Sie müssen zumindest eine Buchungsinstanz anlegen, bevor Sie dieses Formular nutzen können!';
$string['optionformconfiggetpro'] = 'Mit Booking <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span> haben Sie die Möglichkeit, mit Drag & Drop individuelle Formulare für bestimmte Nutzer:innen-Gruppen und Kontexte
(z.B. nur für eine bestimmte Buchungsinstanz) anzulegen.';
$string['optionformconfiginfotext'] = 'Mit diesem PRO-Feature können Sie sich mit Drag & Drop und den Checkboxen beliebige Buchungsoptionsformulare zusammenstellen.
Die einzelnen Formulare werden auf bestimmten Kontext-Ebenen (z.B. pro Buchungsinstanz, Systemweit...) definiert. Den jeweiligen Nutzer:innen sind die Formulare nur zugänglich,
wenn Sie die jeweils entsprechende Berechtigung haben.';
$string['optionformconfignotsaved'] = 'Es wurde keine besondere Formular-Definition gespeichert';
$string['optionformconfigsaved'] = 'Konfiguration für das Buchungsoptionsformular gespeichert.';
$string['optionformconfigsavedcourse'] = 'Ihre Formular-Definition wurde auf dem Kontextlevel Kurs gespeichert';
$string['optionformconfigsavedcoursecat'] = 'Ihre Formular-Definition wurde auf dem Kontextlevel Kurskategorie gespeichert';
$string['optionformconfigsavedmodule'] = 'Ihre Formular-Definition wurde auf dem Kontextlevel Modul gespeichert';
$string['optionformconfigsavedother'] = 'Ihre Formular-Definition wurde auf Kontextlevel {$a} gespeichert';
$string['optionformconfigsavedsystem'] = 'Ihre Formular-Definition wurde auf dem Kontextlevel System gespeichert';
$string['optionformconfigsubtitle'] = '<p>Hier können Sie nicht benötigte Funktionalitäten entfernen, um das Formular für die Erstellung von Buchungsoptionen übersichtlicher zu gestalten.</p>
<p><strong>ACHTUNG:</strong> Deaktivieren Sie nur Felder, von denen Sie sicher sind, dass Sie sie nicht benötigen!</p>';
$string['optionformfallbackcapability'] = 'Ersatzformular für Nutzer:innen ohne Berechtigung für ein Buchungsoptionsformular';
$string['optionformfallbackcapability_desc'] = 'Nutzer:innen, die Buchungsoptionen bearbeiten oder anlegen dürfen, aber keine der Berechtigungen für ein Buchungsoptionsformular haben (mod/booking:expertoptionform oder mod/booking:reducedoptionform1-5), sehen ein leeres Formular. Das betrifft z.B. Trainer:innen einer Buchungsoption, die nicht im Kurs eingeschrieben sind (siehe "Kurs-Login für das Bearbeiten von Buchungsoptionen erforderlich"). Wählen Sie die Formular-Definition, die für diese Nutzer:innen verwendet werden soll. Die Berechtigung zum Bearbeiten einer Buchungsoption wird durch diese Einstellung nicht verändert.';
$string['optionid'] = 'Option ID';
$string['optionidentifier'] = 'Identifikator';
$string['optionidentifier_help'] = 'Geben Sie einen eindeutigen Identifikator für diese Buchungsoption an.';
$string['optioninvisible'] = 'Unsichtbar (außer für Personen mit dem Recht, unsichtbare Buchungsoptionen zu sehen)';
$string['optionlabel'] = 'Bezeichnung';
$string['optionmenu'] = 'Diese Buchungsoption';
$string['optionmoved'] = 'Buchungsoption verschoben';
$string['optionnoimage'] = 'Kein Bild';
$string['optionparent'] = 'Übergeordnetes Element';
$string['optionsdownloadfields'] = 'Buchungsübersicht - Download (CSV, XLSX...)';
$string['optionsfield'] = 'Buchungsoptionsfeld';
$string['optionsfields'] = 'Buchungsoptionsfelder';
$string['optionshdr'] = 'Optionen';
$string['optionsiamresponsiblefor'] = 'Ich bin Kontaktperson';
$string['optionsiteach'] = 'Von mir geleitet';
$string['optionspagefields'] = 'Buchungsübersicht - Seite';
$string['optionspecificcampaignwarning'] = '
Wenn Sie ein Buchungsoptionsfeld auswählen, wird die Kampagne nur für jede Buchungsoptionen angewandt, die diese Anforderungen erfüllen.
<div class="alert alert-warning style="margin-left: 200px;">
<i class="fa fa-exclamation-triangle" aria-hidden="true"></i>
<span> Achtung: Entsprechend Ihrer Einstellungen kann diese Kampagne die Verfügbarkeit von sehr vielen Buchungsoptionen blockieren.</span>
</div>
Wenn Sie auch ein Benutzerdefiniertes User Profilfeld wählen, wird der Preis nur dann geändert, wenn BEIDE Anforderungen erfüllt sind.';
$string['optionstoconfirm'] = 'Zu bestätigende Buchungen';
$string['optiontemplate'] = 'Option template';
$string['optiontemplatename'] = 'Vorlagenname der Buchungsoption';
$string['optiontemplatenotsavednovalidlicense'] = 'Buchungsoption konnte nicht als Vorlage gespeichert werden.
Holen Sie sich die PRO-Version, um beliebig viele Vorlagen erstellen zu können.';
$string['optiontemplates'] = 'Buchungsoptionsvorlagen';
$string['optiontemplatessettings'] = 'Buchungsoptionsvorlagen';
$string['optiontoplevel'] = 'Oberste Ebene';
$string['optiontype'] = 'Buchungsoptionstyp';
$string['optiontype_apply'] = 'Typ anwenden';
$string['optiontype_slotbooking'] = 'Slot-Buchung';
$string['optiontype_withdates'] = 'Mit Terminen';
$string['optiontypefilternormal'] = 'Normal';
$string['optiontypefilterslotbooking'] = 'Slot-Buchung';
$string['optiontypeprohintnoproversion'] = 'Mit <a href="{$a}" target="_blank">Booking PRO</a> erhalten Sie viele starke Funktionen wie Slot-Buchung, unbegrenzte Nachrichtenvorlagen, Shortcodes und Freigabe-Workflows.';
$string['optiontypeslotbookinghint'] = 'Mit <a href="{$a}" target="_blank">Booking PRO</a> können Sie die Zeitslot-Buchungsfunktion nutzen.';
$string['optionviewcustomfields'] = 'Benutzerdefinierte Felder auf Detailseite anzeigen';
$string['optionviewcustomfieldsdesc'] = 'Wählen Sie die benutzerdefinierten Buchungsoptionsfelder aus, die auf der Detailseite von Buchungsoptionen angezeigt werden sollen. Um die Reihenfolge der benutzerdefinierten Felder auf der Detailseite zu ändern, können Sie einfach die Reihenfolge der benutzerdefinierten Felder <a href="/mod/booking/customfield.php" target="_blank">hier</a> ändern.';
$string['optionvisibility'] = 'Sichtbarkeit';
$string['optionvisibility_help'] = 'Stellen Sie ein, ob die Buchungsoption für jede:n sichtbar sein soll oder nur für berechtigte Nutzer:innen.';
$string['optionvisible'] = 'Für alle sichtbar (Standard)';
$string['optionvisibledirectlink'] = 'Für nicht berechtigte Personen nur mit direktem Link sichtbar';
$string['optionwithdatebookingoptionsfromcondition'] = '{$a->text} ({$a->date})';
$string['organizatorname'] = 'Name des Organisators';
$string['organizatorname_help'] = 'Sie können den Namen des Organisators/der Organisatorin manuell eingeben oder aus einer Liste von
früheren Organisator:innen auswählen. Sie können nur eine/n Organisator/in angeben. Sobald
Sie speichern, wird der/die Organisator/in zur Liste hinzugefügt.';
$string['orotherfield'] = 'ODER weiteres Feld';
$string['otherbookingaddrule'] = 'Neue Buchungsoption hinzufügen';
$string['otherbookinglimit'] = "Limit";
$string['otherbookinglimit_help'] = "Anzahl der Nutzer:innen die von dieser Buchungsoption akzeptiert werden. 0 bedeutet unlimitiert.";
$string['otherbookingnumber'] = 'Nutzer:innen-Anzahl';
$string['otherbookingoptions'] = 'Nutzer:innen dieser Buchungsoption zulassen';
$string['otherbookingsuccessfullysaved'] = 'Buchungsoption gespeichert!';
$string['otheroptionsavailable'] = 'Gegebene verknüpfte Optionen verfügbar';
$string['otheroptionsnotavailable'] = 'Verknüpfte Buchungsoption(en) nicht verfügbar';
$string['overridecondition'] = 'Einschränkung';
$string['overrideconditioncheckbox'] = 'Steht in Bezug zu einer anderen Einschränkung';
$string['overrideoperator'] = 'Operator';
$string['overrideoperator:and'] = 'UND';
$string['overrideoperator:or'] = 'ODER';
$string['overwriteblockingwarnings'] = 'Warnungen mit unten stehendem Text überschreiben';
$string['page:bookingpolicy'] = 'Buchungsbedingungen';
$string['page:bookingreview'] = 'Buchung prüfen';
$string['page:bookitbutton'] = 'Buchen';
$string['page:checkout'] = 'Zur Bezahlung';
$string['page:confirmation'] = 'Buchung abgeschlossen';
$string['page:customform'] = 'Formular ausfüllen';
$string['page:slotbooking'] = 'Slot auswählen';
$string['page:slotmove'] = 'Ihre Slot(s) verschieben/stornieren';
$string['page:subbooking'] = 'Zusätzliche Buchungen';
$string['paginationnum'] = 'Anzahl der Einträge pro Seite';
$string['participant'] = "Nutzer:in Name";
$string['pdfahint'] = 'Ist „PDF/A-2b-konforme PDFs erzeugen“ in den Einstellungen des Plugins Wunderbyte Table (local_wunderbyte_table) aktiviert, wird diese Vorlage als PDF/A-2b gerendert: Verwenden Sie die Schriften FreeSans / FreeSerif / FreeMono (Helvetica, Arial → FreeSans; Times → FreeSerif; Courier → FreeMono) und RGB-Bilder (PNG oder JPEG, kein CMYK).';
$string['pdflandscape'] = 'Querformat';
$string['pdforientation'] = 'Ausrichtung';
$string['pdfportrait'] = 'Hochformat';
$string['pdftitleinstance'] = 'Name der Buchungsinstanz';
$string['pdftitleinstanceoption'] = 'Name der Buchungsinstanz: Name der Buchungsoption';
$string['pdftitleoption'] = 'Name der Buchungsoption';
$string['percentageavailableplaces'] = 'Prozent der verfügbaren Plätze';
$string['percentageavailableplaces_help'] = 'Geben Sie einen gültigen Prozentsatz zwischen 0 und 100 an (ohne %-Zeichen!).';
$string['performanceaddnotes'] = 'Füge Notizen hinzu, um den Lauf zu markieren:';
$string['performanceselectitem'] = 'Element auswählen:';
$string['performanceshortcodename'] = 'Dein aktueller Shortcode ist ';
$string['performancesidebar'] = 'Seitenleiste';
$string['performancesidebarempty'] = 'Keine Seitenleiste Einträge verfügbar';
$string['personnr'] = 'Person Nr. {$a}';
$string['placeholdernotresolved'] = 'Platzhalter {$a->classname} der aufgelöst werden muss konnte nicht aufgelöst werden.';
$string['placeholders'] = 'Platzhalter';
$string['placeholders_help'] = 'Lassen Sie dieses Feld leer, um den Standardtext der Website zu verwenden.';
$string['places'] = 'Plätze';
$string['placesinfoshowbooked'] = 'Gebuchte Plätze anzeigen';
$string['placesinfoshowfreeonly'] = 'Text für freie Plätze anzeigen';
$string['placesinfoshowinfotexts'] = 'Verfügbarkeitstexte anzeigen';
$string['pluginadministration'] = 'Booking administration';
$string['pluginname'] = 'Booking';
$string['pollstartdate'] = "Start Datum der Umfrage";
$string['pollstrftimedate'] = '%Y-%m-%d';
$string['pollurl'] = 'Link zur Umfrage';
$string['pollurlplaceholdersexplanation'] = 'Use placeholders like this: /mod/surveypro/view.php?myname={firstname} <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['pollurlplaceholdersnoproversion'] = 'Mit <a href="{$a}" target="_blank">Booking PRO</a> können Sie Platzhalter innerhalb des Umfragelinks verwenden.';
$string['pollurlteachers'] = 'Trainer:innen Umfragelink';
$string['pollurlteacherstemplate'] = 'Vorlage für Trainer:innen Umfragelink';
$string['pollurlteacherstext'] = 'Umfragetext für Trainer:innen';
$string['pollurlteacherstextmessage'] = 'Bitte nehmen Sie an der Umfrage teil:
Link zur Umfrage: <a href="{pollurlteachers}" target="_blank">{pollurlteachers}</a>
';
$string['pollurlteacherstextsubject'] = 'Bitte nehmen Sie an der Umfrage teil';
$string['pollurltemplate'] = 'Vorlage für Umfragelink';
$string['pollurltemplate_desc'] = 'Hier können Sie eine Vorlage für den Umfragelink definieren. Diese wird dann immer bei neuen Buchungsoptionen verwendet.';
$string['pollurltemplateheading'] = 'Umfragelink-Vorlage';
$string['pollurltext'] = 'Umfragelink senden';
$string['pollurltextmessage'] = 'Bitte nehmen Sie an der Umfrage teil:
Link zur Umfrage: <a href="{pollurl}" target="_blank">{pollurl}</a>
';
$string['pollurltextsubject'] = 'Bitte nehmen Sie an der Umfrage teil';
$string['populatefromtemplate'] = 'Mit Vorlage ausfüllen';
$string['postprogressstring'] = '% erreicht';
$string['potentialsubscribers'] = 'Mögliche Nutzer:innen';
$string['prepareimport'] = "Bereite den Import vor";
$string['presence'] = "Anwesenheitsstatus";
$string['presencechanged'] = 'Anwesenheitsstatus geändert';
$string['presencechangedhistory'] = 'Die Anwesenheit wurde von "{$a->presenceold}" zu "{$a->presencenew}" geändert.';
$string['presencechangedinfo'] = 'Die Anwesenheit von {$a->relateduser} wurde von "{$a->presenceold}" zu "{$a->presencenew}" geändert.';
$string['presencecount'] = 'Anwesenheiten';
$string['presenceoptions'] = "Möglicher Anwesenheitsstatus";
$string['presenceoptions_desc'] = "Welcher Status soll zur Verfügung stehen?";
$string['presencestatustoissuecertificate'] = 'Zertifikatsausstellung mit Anwesenheitsstatus <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['presencestatustoissuecertificate_desc'] = "Wenn aktiviert, kann ein Zertifikat NUR mit dem ausgewählten Anwesenheitsstatus ausgestellt werden. Der Abschluss der Buchungsoption hat dann keine Auswirkung mehr.";
$string['previewcfg_allowupdate'] = 'Buchungsänderungen erlauben';
$string['previewcfg_bookingpolicy'] = 'Buchungsbedingungen';
$string['previewcfg_cancancelbook'] = 'Stornierung erlauben';
$string['previewcfg_daystonotify'] = 'Tage vor dem Termin für die Benachrichtigung der Teilnehmenden';
$string['previewcfg_daystonotifyteachers'] = 'Tage vor dem Termin für die Benachrichtigung der Trainer:innen';
$string['previewcfg_duration'] = 'Standarddauer';
$string['previewcfg_eventtype'] = 'Terminart';
$string['previewcfg_intro'] = 'Beschreibung / Einleitung';
$string['previewcfg_maxperuser'] = 'Max. Buchungen pro Person';
$string['previewcfg_name'] = 'Name';
$string['previewcfg_notifyemail'] = 'E-Mail-Adresse für Benachrichtigungen (Teilnehmende)';
$string['previewcfg_notifyemailteachers'] = 'E-Mail-Adresse für Benachrichtigungen (Trainer:innen)';
$string['previewcfg_organizatorname'] = 'Name der Veranstalterin bzw. des Veranstalters';
$string['previewcfg_paginationnum'] = 'Optionen pro Seite';
$string['previewcfg_points'] = 'Punkte';
$string['previewcfg_pollurl'] = 'Umfrage-URL (Teilnehmende)';
$string['previewcfg_pollurlteachers'] = 'Umfrage-URL (Trainer:innen)';
$string['previewcfg_pollurlteacherstext'] = 'Linktext der Umfrage-URL (Trainer:innen)';
$string['previewcfg_pollurltext'] = 'Linktext der Umfrage-URL (Teilnehmende)';
$string['previewcfg_sendmail'] = 'Bestätigungs-E-Mail senden';
$string['previewcfg_sendmailtobooker'] = 'E-Mail an die buchende Person senden';
$string['previewcfg_showinapi'] = 'In API anzeigen';
$string['previewcfg_switchtemplates'] = 'Nutzer:innen können die Ansicht wechseln';
$string['previewcfg_switchtemplatesselection'] = 'Ansichten, zwischen denen gewechselt werden kann';
$string['previewcfg_viewparam'] = 'Standardansicht';
$string['previewlabel_active'] = 'Aktiv';
$string['previewlabel_address'] = 'Adresse';
$string['previewlabel_appliesto'] = 'Gilt für';
$string['previewlabel_availabilitywindow'] = 'Verfügbarkeitszeitraum';
$string['previewlabel_bookingcloses'] = 'Buchung endet';
$string['previewlabel_bookingopens'] = 'Buchung beginnt';
$string['previewlabel_days'] = 'Tage';
$string['previewlabel_defaultprice'] = 'Standardpreis';
$string['previewlabel_end'] = 'Ende';
$string['previewlabel_fieldcategory'] = 'Kategorie';
$string['previewlabel_fielddefault'] = 'Standardwert';
$string['previewlabel_fieldname'] = 'Feldname';
$string['previewlabel_fieldnewshortname'] = 'Neuer Kurzname';
$string['previewlabel_fieldoptions'] = 'Auswählbare Werte';
$string['previewlabel_fieldrequired'] = 'Pflichtfeld';
$string['previewlabel_fieldshortname'] = 'Kurzname';
$string['previewlabel_fieldtype'] = 'Feldtyp';
$string['previewlabel_fieldunique'] = 'Eindeutige Werte';
$string['previewlabel_identifier'] = 'Bezeichner';
$string['previewlabel_location'] = 'Ort';
$string['previewlabel_mailbody'] = 'E-Mail-Text';
$string['previewlabel_mailsubject'] = 'E-Mail-Betreff';
$string['previewlabel_markcompleted'] = 'Als abgeschlossen markieren';
$string['previewlabel_matchcount'] = 'Passende Optionen';
$string['previewlabel_name'] = 'Name';
$string['previewlabel_optionfieldempty'] = 'Nur wo das Feld leer ist';
$string['previewlabel_options'] = 'Optionen';
$string['previewlabel_participants'] = 'Teilnehmende';
$string['previewlabel_prices'] = 'Preise';
$string['previewlabel_question'] = 'Frage';
$string['previewlabel_requestedtarget'] = 'Angefordertes Ziel';
$string['previewlabel_rulename'] = 'Regelname';
$string['previewlabel_seats'] = 'Plätze';
$string['previewlabel_seatsperslot'] = 'Plätze pro Slot';
$string['previewlabel_sessions'] = 'Termine';
$string['previewlabel_slotlength'] = 'Slot-Länge';
$string['previewlabel_sortorder'] = 'Sortierreihenfolge';
$string['previewlabel_start'] = 'Start';
$string['previewlabel_targetactivity'] = 'Buchungsaktivität';
$string['previewlabel_teacher'] = 'Trainer:in';
$string['previewlabel_template'] = 'Vorlage';
$string['previewlabel_ticketconfirmidentity'] = 'Identitätsprüfung verlangen';
$string['previewlabel_ticketdesign'] = 'Ticket-Design';
$string['previewlabel_ticketextrainfo'] = 'Zusätzliche Ticketinformationen';
$string['previewlabel_ticketpersonalized'] = 'Personalisiertes Ticket';
$string['previewlabel_updateexisting'] = 'Bestehende Buchungen aktualisieren';
$string['previewlabel_valid'] = 'Gültig';
$string['previewlabel_visibility'] = 'Sichtbarkeit';
$string['previewlabel_waitinglist'] = 'Warteliste';
$string['previewlabel_weekdays'] = 'Wochentage';
$string['previewsummary_slotbooking'] = 'Buchbar {$a->window} an {$a->weekdays}, Slots zu {$a->duration} Minuten, Kapazität {$a->seats}, {$a->validity}.';
$string['previewtitle_addpricecategory'] = 'Preiskategorie hinzufügen';
$string['previewtitle_bookusers'] = 'Benutzer:innen buchen';
$string['previewtitle_bulkupdate'] = 'Mehrere Buchungsoptionen aktualisieren';
$string['previewtitle_configureinstance'] = 'Einstellungen der Buchungsinstanz aktualisieren';
$string['previewtitle_createoption'] = 'Buchungsoption erstellen';
$string['previewtitle_createoptionfield'] = 'Buchungsoptionsfeld anlegen';
$string['previewtitle_createrule'] = 'Regel aus Vorlage erstellen';
$string['previewtitle_createslotbooking'] = 'Slot-Buchungsoption erstellen';
$string['previewtitle_updateoption'] = 'Buchungsoption aktualisieren';
$string['previewtitle_updateoptionfield'] = 'Buchungsoptionsfeld ändern';
$string['previewtitle_updaterule'] = 'Regel aktualisieren';
$string['previewtitle_updatetrainer'] = 'Trainer:innen aktualisieren';
$string['previewvalue_active'] = 'Aktiv';
$string['previewvalue_alloptions'] = 'Alle Optionen';
$string['previewvalue_andnmore'] = '+{$a} weitere';
$string['previewvalue_hidden'] = 'Verborgen';
$string['previewvalue_inactive'] = 'Inaktiv';
$string['previewvalue_minutes'] = '{$a} Minuten';
$string['previewvalue_noptions'] = '{$a} Option(en)';
$string['previewvalue_sessions'] = '{$a} Termin(e)';
$string['previewvalue_sessions_none'] = 'Keine Termine ermittelt — die angegebenen Daten fehlen oder sind ungültig';
$string['previewvalue_ticketdesignunresolved'] = 'Design "{$a}" ist unbekannt oder mehrdeutig - es wird nicht gespeichert';
$string['previewvalue_ticketsoff'] = 'Keine Eintrittstickets';
$string['previewvalue_unlimited'] = 'Unbegrenzt';
$string['previewvalue_visible'] = 'Sichtbar';
$string['previewvalue_visiblelink'] = 'Nur über direkten Link sichtbar';
$string['previous'] = 'Vorherige';
$string['previouslybooked'] = 'Bereits gebucht';
$string['price'] = 'Preis';
$string['pricecategories'] = 'Booking: Preiskategorien';
$string['pricecategoriessaved'] = 'Preiskategorien wurden gespeichert';
$string['pricecategoriessubtitle'] = '<p>Hier können Sie unterschiedliche Kategorien von Preisen definieren,
    z.B. eigene Preiskategorien für Studierende, Mitarbeitende oder Externe.
    <b>Achtung:</b> Sobald Sie eine Kategorie erstellt haben, können Sie diese nicht mehr löschen.
    Sie können Kategorien aber umbenennen oder deaktivieren.</p>';
$string['pricecategory'] = 'Preiskategorie';
$string['pricecategorychanged'] = 'Preiskategorie geändert';
$string['pricecategorychoosehighest'] = 'Höchst sortierte Preiskategorie wird zuerst gewählt';
$string['pricecategorychoosehighest_desc'] = 'Hat ein/e Nutzer:in mehrere Preiskategorie-Identifier in seinem Userprofil hinterlegt, wird die am höchsten gereihte Preiskategorie zuerst gewählt. Standard ist die niedrigste.';
$string['pricecategoryfallback'] = 'Nutze standard Preiskategorie als Fallback';
$string['pricecategoryfallback_desc'] = 'Nutze default Preiskategorie wenn keine passende Kategorie gefunden wurde';
$string['pricecategoryfield'] = 'Nutzerprofilfeld für die Preiskategorie';
$string['pricecategoryfielddesc'] = 'Wählen Sie ein Nutzerprofilfeld aus, in dem für jede/n Nutzer/in der Identifikator der Preiskategorie gesichert wird.';
$string['pricecategoryidentifier'] = 'Identifikator der Preiskategorie';
$string['pricecategoryidentifier_help'] = 'Geben Sie einen Kurztext ein mit dem die Preiskategorie identifiziert werden soll, z.B. "stud" oder "akad".';
$string['pricecategoryname'] = 'Bezeichnung der Preiskategorie';
$string['pricecategoryname_help'] = 'Geben Sie den Namen der Preiskategorie ein, der in Buchungsoptionen angezeigt wird, z.B. "Akademikerpreis".';
$string['pricecatsortorder'] = 'Sortierung (Zahl)';
$string['pricecatsortorder_help'] = 'Geben Sie eine ganze Zahl ein. "1" bedeutet, dass die Kategorie auf Platz 1 angezeigt wird, "2" an zweiter Stelle usw.';
$string['pricecurrency'] = 'Währung';
$string['pricefactor'] = 'Preisfaktor';
$string['pricefactor_help'] = 'Geben Sie einen Wert an, mit dem der Preis multipliziert werden soll. Um die Preise beispielsweise um 20% zu vergünstigen, geben Sie den Wert 0,8 ein.';
$string['priceformulaadd'] = 'Absolutwert';
$string['priceformulaadd_help'] = 'Zusätzlicher Wert, der zum Ergebnis <strong>addiert</strong> werden soll.';
$string['priceformulaheader'] = 'Preisformel <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['priceformulaheader_desc'] = "Eine Preisformel verwenden, um Preise automatisch berechnen zu können.";
$string['priceformulainfo'] = '<a data-toggle="collapse" data-bs-toggle="collapse" href="#priceformula" role="button" aria-expanded="false" aria-controls="priceformula">
<i class="fa fa-code"></i> Preisformel-JSON anzeigen...
</a>
<div class="collapse" id="priceformula">
<samp>{$a->formula}</samp>
</div><br>
<a href="{$a->url}" target="_blank"><i class="fa fa-edit"></i> Formel bearbeiten...</a><br><br>
Unterhalb können Sie zusätzlich einen manuellen Faktor (Multiplikation) und einen Absolutwert (Addition) hinzufügen.';
$string['priceformulaisactive'] = 'Beim Speichern Preise mit Preisformel neu berechnen (aktuelle Preise werden überschrieben).';
$string['priceformulamultiply'] = 'Manueller Faktor';
$string['priceformulamultiply_help'] = 'Zusätzlicher Wert mit dem das Ergebnis <strong>multipliziert</strong> werden soll.';
$string['priceformulaoff'] = 'Neuberechnung der Preise verhindern';
$string['priceformulaoff_help'] = 'Aktivieren Sie diese Option, um zu verhindern, dass die Funktion "Alle Preise der Instanz mit Formel neu berechnen"
 die Preise für diese Buchungsoption neu berechnet.';
$string['priceisalwayson'] = 'Preise immer aktiviert';
$string['priceisalwayson_desc'] = 'Wenn Sie dieses Häkchen aktivieren, können Preise für einzelne Buchungsoptionen NICHT abgeschalten werden.
 Es ist aber dennoch möglich, 0 EUR als Preis einzustellen.';
$string['privacy:metadata:booking_bulk_check'] = 'Eingereihte und zurückgestellte Regel-Mails der Massenversand-Prüfung';
$string['privacy:metadata:booking_bulk_check:optionid'] = 'Die Buchungsoption, um die es in der Mail geht';
$string['privacy:metadata:booking_bulk_check:ruleid'] = 'Die Buchungsregel, die die Mail eingereiht hat';
$string['privacy:metadata:booking_bulk_check:scheduledtime'] = 'Wann die Mail rausgehen soll';
$string['privacy:metadata:booking_bulk_check:status'] = 'Ob die Mail eingereiht, zurückgestellt, freigegeben oder verschickt ist';
$string['privacy:metadata:booking_bulk_check:userid'] = 'Empfänger:in der Mail';
$string['privacy:metadata:bookingaimessages'] = 'Einzelne Nachrichten innerhalb von Konversations-Threads des KI-Agenten.';
$string['privacy:metadata:bookingaimessages:content'] = 'Der unverarbeitete Nachrichtentext.';
$string['privacy:metadata:bookingaimessages:role'] = 'Rolle der Nachricht: Nutzer:in, Assistent oder System.';
$string['privacy:metadata:bookingaimessages:structuredjson'] = 'Strukturierter Zustand, der aus der Nachricht extrahiert wurde.';
$string['privacy:metadata:bookingaimessages:threadid'] = 'Der Thread, zu dem diese Nachricht gehört.';
$string['privacy:metadata:bookingaimessages:timecreated'] = 'Der Zeitpunkt, zu dem die Nachricht erstellt wurde.';
$string['privacy:metadata:bookingaimessages:userid'] = 'Die Nutzer-ID, zu der diese Nachricht gehört.';
$string['privacy:metadata:bookingairuns'] = 'Ausführungsläufe des KI-Agenten, die auszuführende oder bereits ausgeführte Aktionen protokollieren.';
$string['privacy:metadata:bookingairuns:cmid'] = 'Die Kursmodul-ID für diesen Lauf.';
$string['privacy:metadata:bookingairuns:commandsjson'] = 'Validierte Befehle als JSON.';
$string['privacy:metadata:bookingairuns:resultsjson'] = 'Ausführungsergebnisse pro Befehl als JSON.';
$string['privacy:metadata:bookingairuns:status'] = 'Status des Laufs (ausstehend, eingereiht, läuft, abgeschlossen, fehlgeschlagen).';
$string['privacy:metadata:bookingairuns:threadid'] = 'Der Thread, zu dem dieser Lauf gehört.';
$string['privacy:metadata:bookingairuns:timecreated'] = 'Der Zeitpunkt, zu dem der Lauf erstellt wurde.';
$string['privacy:metadata:bookingairuns:timemodified'] = 'Der Zeitpunkt der letzten Änderung des Laufs.';
$string['privacy:metadata:bookingairuns:userid'] = 'Die Nutzer-ID, die diesen Lauf ausgelöst hat.';
$string['privacy:metadata:bookingaithreads'] = 'KI-Konversations-Threads, die von Nutzer:innen für Buchungsinstanzen erstellt wurden.';
$string['privacy:metadata:bookingaithreads:bookingid'] = 'Die ID der Buchungsinstanz.';
$string['privacy:metadata:bookingaithreads:cmid'] = 'Die Kursmodul-ID der Buchungsinstanz.';
$string['privacy:metadata:bookingaithreads:metadatajson'] = 'Als JSON gespeicherte Analyse-Metadaten.';
$string['privacy:metadata:bookingaithreads:status'] = 'Status des Threads (aktiv oder geschlossen).';
$string['privacy:metadata:bookingaithreads:timecreated'] = 'Der Zeitpunkt, zu dem der Thread erstellt wurde.';
$string['privacy:metadata:bookingaithreads:timemodified'] = 'Der Zeitpunkt der letzten Änderung des Threads.';
$string['privacy:metadata:bookingaithreads:userid'] = 'Die Nutzer-ID, der dieser Thread gehört.';
$string['privacy:metadata:bookinganswers'] = 'Stellt die Buchung eines Termins dar';
$string['privacy:metadata:bookinganswers:bookingid'] = 'ID der Buchungsinstanz';
$string['privacy:metadata:bookinganswers:completed'] = 'Die buchende Person hat die Aufgabe abgeschlossen';
$string['privacy:metadata:bookinganswers:frombookingid'] = 'ID der verbundenen Buchung';
$string['privacy:metadata:bookinganswers:notes'] = 'Zusätzliche Notizen';
$string['privacy:metadata:bookinganswers:numrec'] = 'Datensatznummer';
$string['privacy:metadata:bookinganswers:optionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookinganswers:status'] = 'Statusinformation zu dieser Buchung';
$string['privacy:metadata:bookinganswers:timecreated'] = 'Zeitstempel der Erstellung der Buchung';
$string['privacy:metadata:bookinganswers:timemodified'] = 'Zeitstempel der letzten Änderung der Buchung';
$string['privacy:metadata:bookinganswers:userid'] = 'Person, die für diesen Termin gebucht ist';
$string['privacy:metadata:bookinganswers:waitinglist'] = 'Wahr, wenn die Person auf der Warteliste steht';
$string['privacy:metadata:bookingenrollinkbundles'] = 'Kontingent an Plätzen';
$string['privacy:metadata:bookingenrollinkbundles:baid'] = 'ID der Buchungsantwort';
$string['privacy:metadata:bookingenrollinkbundles:courseid'] = 'ID des Kurses';
$string['privacy:metadata:bookingenrollinkbundles:erlid'] = 'Hashwert zur Gegenprüfung';
$string['privacy:metadata:bookingenrollinkbundles:optionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookingenrollinkbundles:places'] = 'Gesamtanzahl der Plätze';
$string['privacy:metadata:bookingenrollinkbundles:timecreated'] = 'Zeitstempel der Erstellung des Datensatzes';
$string['privacy:metadata:bookingenrollinkbundles:timemodified'] = 'Zeitstempel der letzten Änderung des Datensatzes';
$string['privacy:metadata:bookingenrollinkbundles:userid'] = 'Benutzer-ID für den Datensatz';
$string['privacy:metadata:bookingenrollinkbundles:usermodified'] = 'Die Person, die die Änderung vorgenommen hat';
$string['privacy:metadata:bookingenrollinkitems'] = 'Die Elemente, die in einem Kontingent erworben werden können';
$string['privacy:metadata:bookingenrollinkitems:consumed'] = 'Kennzeichen für offen oder verbraucht';
$string['privacy:metadata:bookingenrollinkitems:erlid'] = 'Hash des Kontingents';
$string['privacy:metadata:bookingenrollinkitems:timecreated'] = 'Zeitstempel der Erstellung des Datensatzes';
$string['privacy:metadata:bookingenrollinkitems:timemodified'] = 'Zeitstempel der letzten Änderung des Datensatzes';
$string['privacy:metadata:bookingenrollinkitems:userid'] = 'Benutzer-ID für den Datensatz';
$string['privacy:metadata:bookinghistory'] = 'Protokolliert den Verlauf der Benutzerinteraktionen';
$string['privacy:metadata:bookinghistory:json'] = 'Zusätzliche Daten zum Buchungsverlauf';
$string['privacy:metadata:bookinghistory:status'] = 'Statusnummer der Buchung';
$string['privacy:metadata:bookinghistory:userid'] = 'Die ID der Person, die die Buchung erstellt hat';
$string['privacy:metadata:bookingicalsequence'] = 'iCal-Sequenz';
$string['privacy:metadata:bookingicalsequence:optionid'] = 'ID der Buchungsoption für iCal';
$string['privacy:metadata:bookingicalsequence:sequencevalue'] = 'Wert der iCal-Sequenz';
$string['privacy:metadata:bookingicalsequence:userid'] = 'Benutzer-ID für iCal';
$string['privacy:metadata:bookingodtdeductions'] = 'Diese Tabelle protokolliert, ob ein Teil des Honorars einer Trainerin bzw. eines Trainers bei fehlenden Stunden abgezogen werden soll.';
$string['privacy:metadata:bookingodtdeductions:optiondateid'] = 'Die ID des Optionstermins';
$string['privacy:metadata:bookingodtdeductions:reason'] = 'Grund für den Abzug.';
$string['privacy:metadata:bookingodtdeductions:timecreated'] = 'Zeitpunkt der Erstellung';
$string['privacy:metadata:bookingodtdeductions:timemodified'] = 'Zeitpunkt der letzten Änderung';
$string['privacy:metadata:bookingodtdeductions:userid'] = 'Benutzer-ID der Trainerin bzw. des Trainers, die bzw. der für diesen Optionstermin einen Abzug erhält.';
$string['privacy:metadata:bookingodtdeductions:usermodified'] = 'Die Person, die die Änderung vorgenommen hat';
$string['privacy:metadata:bookingoptiondatesanswers'] = 'Status der Optionstermine für die Person';
$string['privacy:metadata:bookingoptiondatesanswers:json'] = 'Zusatzdaten';
$string['privacy:metadata:bookingoptiondatesanswers:notes'] = 'Notizen';
$string['privacy:metadata:bookingoptiondatesanswers:optiondateid'] = 'ID des Optionstermins';
$string['privacy:metadata:bookingoptiondatesanswers:optionid'] = 'ID der Option';
$string['privacy:metadata:bookingoptiondatesanswers:status'] = 'Statusnummer';
$string['privacy:metadata:bookingoptiondatesanswers:timecreated'] = 'Zeitpunkt der Erstellung';
$string['privacy:metadata:bookingoptiondatesanswers:timemodified'] = 'Zeitpunkt der letzten Änderung';
$string['privacy:metadata:bookingoptiondatesanswers:userid'] = 'Benutzer-ID für den Datensatz';
$string['privacy:metadata:bookingoptiondatesanswers:usermodified'] = 'Die Person, die die Änderung vorgenommen hat';
$string['privacy:metadata:bookingoptiondatesteachers'] = 'Erfasst die Trainer:innen für jeden Termin.';
$string['privacy:metadata:bookingoptiondatesteachers:optiondateid'] = 'ID des Optionstermins';
$string['privacy:metadata:bookingoptiondatesteachers:userid'] = 'Die Benutzer-ID der Trainerin bzw. des Trainers.';
$string['privacy:metadata:bookingpendingdata'] = 'Daten, die vor der Buchung eingegeben wurden (Formularwerte, Slot-Auswahl). Sie werden für eine Reservierung im Warenkorb aufbewahrt, bis die Buchung erfolgt ist, höchstens 48 Stunden';
$string['privacy:metadata:bookingpendingdata:area'] = 'Art der Daten (z. B. Formularwerte oder Slot-Auswahl)';
$string['privacy:metadata:bookingpendingdata:json'] = 'Die eingegebenen Daten';
$string['privacy:metadata:bookingpendingdata:optionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookingpendingdata:timecreated'] = 'Zeitpunkt, ab dem die Daten aufbewahrt werden';
$string['privacy:metadata:bookingpendingdata:userid'] = 'ID der Person, die die Daten eingegeben hat';
$string['privacy:metadata:bookingratings'] = 'Ihre Bewertung eines Termins';
$string['privacy:metadata:bookingratings:optionid'] = 'ID der bewerteten Buchungsoption';
$string['privacy:metadata:bookingratings:rate'] = 'Vergebene Bewertung';
$string['privacy:metadata:bookingratings:userid'] = 'Person, die diesen Termin bewertet hat';
$string['privacy:metadata:bookingslotmoves'] = 'Ausstehende und abgeschlossene Umbuchungen der gebuchten Slots einer Person inklusive Preisdifferenz';
$string['privacy:metadata:bookingslotmoves:baid'] = 'ID der Buchungsantwort, die umgebucht wird';
$string['privacy:metadata:bookingslotmoves:expiry'] = 'Ablaufzeitpunkt einer ausstehenden Umbuchung';
$string['privacy:metadata:bookingslotmoves:identifier'] = 'Warenkorb-Checkout-Identifier nach Abschluss der Umbuchung';
$string['privacy:metadata:bookingslotmoves:newslots'] = 'Die Ziel-Slots der Umbuchung';
$string['privacy:metadata:bookingslotmoves:oldslots'] = 'Die aufgegebenen Slots der Umbuchung';
$string['privacy:metadata:bookingslotmoves:optionid'] = 'ID der Buchungsoption, zu der die Umbuchung gehört';
$string['privacy:metadata:bookingslotmoves:pricedelta'] = 'Preisdifferenz (neu minus alt), festgeschrieben bei Erstellung';
$string['privacy:metadata:bookingslotmoves:status'] = 'Status der Umbuchung (ausstehend, abgeschlossen oder storniert)';
$string['privacy:metadata:bookingslotmoves:timecreated'] = 'Zeitpunkt der Erstellung der Umbuchung';
$string['privacy:metadata:bookingslotmoves:timemodified'] = 'Zeitpunkt der letzten Änderung der Umbuchung';
$string['privacy:metadata:bookingslotmoves:userid'] = 'Person, deren gebuchte Slots umgebucht werden';
$string['privacy:metadata:bookingslotstudentteacher'] = 'Einer Person zugewiesene:r Trainer:in für eine Slot-Buchungsoption';
$string['privacy:metadata:bookingslotstudentteacher:optionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookingslotstudentteacher:teacherid'] = 'Nutzer-ID der zugewiesenen Trainer:in';
$string['privacy:metadata:bookingslotstudentteacher:timecreated'] = 'Zeitpunkt der Erstellung der Zuweisung';
$string['privacy:metadata:bookingslotstudentteacher:timemodified'] = 'Zeitpunkt der letzten Änderung der Zuweisung';
$string['privacy:metadata:bookingslotstudentteacher:userid'] = 'Person (Teilnehmer:in), der die Trainer:in zugewiesen ist';
$string['privacy:metadata:bookingsubbookinganswers'] = 'Speichert die Antworten (die Buchungen) einer Person für eine bestimmte Zusatzbuchung.';
$string['privacy:metadata:bookingsubbookinganswers:itemid'] = 'Die itemid kann mit der sboptionid übereinstimmen, es gibt jedoch Typen (z. B. Zeitslots, die Slots bereitstellen), bei denen eine sboptionid viele itemids bereitstellt.';
$string['privacy:metadata:bookingsubbookinganswers:json'] = 'Ergänzende Daten, falls erforderlich';
$string['privacy:metadata:bookingsubbookinganswers:optionid'] = 'Die Options-ID';
$string['privacy:metadata:bookingsubbookinganswers:sboptionid'] = 'ID der gebuchten Zusatzbuchung';
$string['privacy:metadata:bookingsubbookinganswers:status'] = 'Der Status der Buchung, also gebucht, Warteliste, im Warenkorb, auf einer Benachrichtigungsliste oder gelöscht';
$string['privacy:metadata:bookingsubbookinganswers:timecreated'] = 'Zeitpunkt der Erstellung';
$string['privacy:metadata:bookingsubbookinganswers:timeend'] = 'Zeitstempel für das Ende dieser Buchung';
$string['privacy:metadata:bookingsubbookinganswers:timemodified'] = 'Zeitpunkt der letzten Änderung';
$string['privacy:metadata:bookingsubbookinganswers:timestart'] = 'Zeitstempel für den Beginn dieser Buchung';
$string['privacy:metadata:bookingsubbookinganswers:userid'] = 'Benutzer-ID der gebuchten Person.';
$string['privacy:metadata:bookingsubbookinganswers:usermodified'] = 'Die Person, die die Änderung vorgenommen hat';
$string['privacy:metadata:bookingsyncattempts'] = 'Protokoll einzelner Einschreibungs-Synchronisationsversuche (Einschreibung/Abmeldung) pro Person zu Diagnosezwecken';
$string['privacy:metadata:bookingsyncattempts:action'] = 'Ob der Versuch eine Einschreibung oder eine Abmeldung war';
$string['privacy:metadata:bookingsyncattempts:bookingoptionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookingsyncattempts:reasoncode'] = 'Ergebniscode des Versuchs';
$string['privacy:metadata:bookingsyncattempts:reasonmessage'] = 'Lesbare Ergebnismeldung des Versuchs';
$string['privacy:metadata:bookingsyncattempts:syncruleid'] = 'ID der Sync-Regel, die den Versuch ausgelöst hat';
$string['privacy:metadata:bookingsyncattempts:timecreated'] = 'Zeitpunkt des Versuchs';
$string['privacy:metadata:bookingsyncattempts:userid'] = 'Person, für die der Einschreibungs-/Abmeldeversuch durchgeführt wurde';
$string['privacy:metadata:bookingteachers'] = 'Trainer:in(nen) eines Termins';
$string['privacy:metadata:bookingteachers:bookingid'] = 'ID der Buchungsinstanz für die Trainerin bzw. den Trainer';
$string['privacy:metadata:bookingteachers:calendarid'] = 'ID des Kalendereintrags für die Trainerin bzw. den Trainer';
$string['privacy:metadata:bookingteachers:completed'] = 'Ob die Aufgabe für die Trainerin bzw. den Trainer abgeschlossen ist';
$string['privacy:metadata:bookingteachers:optionid'] = 'ID der Buchungsoption, die unterrichtet wird';
$string['privacy:metadata:bookingteachers:userid'] = 'Person, die diesen Termin unterrichtet';
$string['privacy:metadata:bookingteacherunavailability'] = 'Abwesenheitszeiträume von Trainer:innen für die Slot-Buchung';
$string['privacy:metadata:bookingteacherunavailability:optionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookingteacherunavailability:reason'] = 'Grund der Abwesenheit';
$string['privacy:metadata:bookingteacherunavailability:teacherid'] = 'Nutzer-ID der abwesenden Trainer:in';
$string['privacy:metadata:bookingteacherunavailability:timecreated'] = 'Zeitpunkt der Erstellung des Eintrags';
$string['privacy:metadata:bookingteacherunavailability:unavailablefrom'] = 'Beginn des Abwesenheitszeitraums';
$string['privacy:metadata:bookingteacherunavailability:unavailableuntil'] = 'Ende des Abwesenheitszeitraums';
$string['privacy:metadata:bookingtickets'] = 'Eintrittstickets zu Buchungen, inklusive eines Daten-Snapshots für das Ticket-PDF';
$string['privacy:metadata:bookingtickets:answerid'] = 'ID der Buchungsantwort, für die das Ticket erstellt wurde';
$string['privacy:metadata:bookingtickets:code'] = 'Eindeutiger Verifikationscode des Tickets, im QR-Code enthalten';
$string['privacy:metadata:bookingtickets:json'] = 'Snapshot der Buchungsoptions- und Nutzerdaten (z.B. voller Name) bei Ticketerstellung, zum Rendern des PDFs';
$string['privacy:metadata:bookingtickets:optionid'] = 'ID der Buchungsoption des Tickets';
$string['privacy:metadata:bookingtickets:personalized'] = 'Ob das Ticket nur für die eingetragene Person gültig ist';
$string['privacy:metadata:bookingtickets:status'] = 'Ob das Ticket gültig oder storniert ist';
$string['privacy:metadata:bookingtickets:timecreated'] = 'Zeitpunkt der Ticketerstellung';
$string['privacy:metadata:bookingtickets:timemodified'] = 'Zeitpunkt der letzten Änderung';
$string['privacy:metadata:bookingtickets:timerevoked'] = 'Zeitpunkt der Stornierung';
$string['privacy:metadata:bookingtickets:userid'] = 'ID der Person, die das Ticket besitzt';
$string['privacy:metadata:bookinguserevents'] = 'Benutzerereignisse im Kalender';
$string['privacy:metadata:bookinguserevents:eventid'] = 'ID des Ereignisses in der Ereignistabelle';
$string['privacy:metadata:bookinguserevents:optiondateid'] = 'ID des Optionstermins (Session) für das Benutzerereignis';
$string['privacy:metadata:bookinguserevents:optionid'] = 'ID der Buchungsoption für das Benutzerereignis';
$string['privacy:metadata:bookinguserevents:userid'] = 'Benutzer-ID für das Benutzerereignis';
$string['privacy:metadata:bookingwaitlistdeclines'] = 'Sperrliste für Nutzer:innen, die ein Wartelisten-Angebot abgelehnt oder verfallen lassen haben';
$string['privacy:metadata:bookingwaitlistdeclines:optionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookingwaitlistdeclines:reason'] = 'Grund der Sperre (abgelehnt oder abgelaufen)';
$string['privacy:metadata:bookingwaitlistdeclines:timecreated'] = 'Zeitpunkt der Sperre';
$string['privacy:metadata:bookingwaitlistdeclines:userid'] = 'ID der Nutzerin/des Nutzers';
$string['privacy:metadata:bookingwaitlistoffers'] = 'Wartelisten-Angebote und -Entscheidungen pro Nutzer:in';
$string['privacy:metadata:bookingwaitlistoffers:expiresat'] = 'Ablaufzeitpunkt des Angebots';
$string['privacy:metadata:bookingwaitlistoffers:offeredat'] = 'Zeitpunkt des Angebots';
$string['privacy:metadata:bookingwaitlistoffers:optionid'] = 'ID der Buchungsoption';
$string['privacy:metadata:bookingwaitlistoffers:status'] = 'Status des Angebots';
$string['privacy:metadata:bookingwaitlistoffers:timecreated'] = 'Erstellungszeitpunkt des Angebots-Datensatzes';
$string['privacy:metadata:bookingwaitlistoffers:userid'] = 'ID der Nutzerin/des Nutzers';
$string['privacy:metadata:restscript'] = 'Die Buchungsaktion "REST-Script ausführen" sendet Buchungsdaten an einen externen REST-Endpunkt. Daten werden nur übertragen, wenn ein:e Trainer:in oder Admin eine solche Aktion explizit für eine Buchungsoption konfiguriert hat; der Ziel-Endpunkt ist Teil dieser Konfiguration.';
$string['privacy:metadata:restscript:customform'] = 'Die Antworten, die die buchende Person im benutzerdefinierten Buchungsformular der Buchungsoption eingegeben hat.';
$string['privacy:metadata:restscript:email'] = 'Die E-Mail-Adresse der buchenden Person (nur, wenn die Aktion Nutzer-Parameter mitsenden soll).';
$string['privacy:metadata:restscript:firstname'] = 'Der Vorname der buchenden Person (nur, wenn die Aktion Nutzer-Parameter mitsenden soll).';
$string['privacy:metadata:restscript:lastname'] = 'Der Nachname der buchenden Person (nur, wenn die Aktion Nutzer-Parameter mitsenden soll).';
$string['privacy:metadata:restscript:placeholders'] = 'Werte, die für Platzhalter im konfigurierten JSON-Request-Body eingesetzt werden; das können Profildaten (z.B. Vorname, Nachname, E-Mail, Anmeldename, Nutzer-ID) und Details der Buchung sein.';
$string['privacy:metadata:restscript:username'] = 'Der Anmeldename der buchenden Person (nur, wenn die Aktion Nutzer-Parameter mitsenden soll).';
$string['problemsofcohortorgroupbooking'] = '<br><p>Es konnten nicht alle Buchungen durchgeführt werden:</p>
<ul>
<li>{$a->notenrolledusers} Nutzer:innen sind nicht in den Kurs eingeschrieben</li>
<li>{$a->notsubscribedusers} Nutzer:innen konnten aus anderen Gründen nicht gebucht werden</li>
</ul>
<p>Der Grund ist wahrscheinlich, dass die zu Buchenden nicht in diesen Kurs eingeschrieben sind und Sie nicht das Recht mod_booking:bookanyone haben</p>';
$string['problemwithdate'] = 'Bitte die Daten überprüfen';
$string['profeatures:appearance'] = '<ul>
<li><b>Wunderbyte Logo und Link ausblenden</b></li>
<li><b>Beschreibungen einklappen</b></li>
<li><b>Terminanzeige einklappen</b></li>
<li><b>Modale (Fenster) ausschalten</b></li>
<li><b>Optionen für Anwesenheitsstatus</b></li>
</ul>';
$string['profeatures:approval'] = '<ul>
<li><b>Bestätigungsworkflows (Buchungen müssen durch bestimmte Personen bestätigt werden)</b></li>
</ul>';
$string['profeatures:automaticcoursecreation'] = '<ul>
<li><b>Benutzerdefiniertes Buchungsoptionfeld, das als Kurskategorie von automatisch erstellten Kursen verwendet werden soll</b></li>
<li><b>Markieren Sie den Kurs mit Tags, um ihn als Vorlage zu verwenden</b></li>
</ul>';
$string['profeatures:availabilityinfotexts'] = '<ul>
<li><b>Beschreibungstexte für verfügbare Buchungsplätze anzeigen</b></li>
<li><b>Aktivierung der Meldung „Nur wenige Plätze verfügbar“</b></li>
<li><b>Beschreibungstexte für verfügbare Wartelistenplätze anzeigen</b></li>
<li><b>Aktivierung der Meldung „Wenige Plätze auf der Warteliste“</b></li>
<li><b>Platz auf der Warteliste anzeigen</b></li>
</ul>';
$string['profeatures:boactions'] = '<ul>
<li><b>Aktionen nach der Buchung aktivieren</b></li>
</ul>';
$string['profeatures:cachesettings'] = '<ul>
<li><b>Kein Caching der Buchungsoptions-Einstellungen</b></li>
<li><b>Kein Caching der Buchungsantworten (Buchungen)</b></li>
</ul>';
$string['profeatures:calendarcustomdescriptions'] = '<ul>
<li><b>Möglichkeit, eine benutzerdefinierte Beschreibung für iCal-Anhangdateien zu erstellen, die Platzhalter unterstützt.</b></li>
<li><b>Möglichkeit, eine benutzerdefinierte Beschreibung für Kalendereinträge zu erstellen, die Platzhalter unterstützt.</b></li>
</ul>';
$string['profeatures:cancellationsettings'] = '<ul>
<li><b>Veränderbare Stornierungsfrist</b></li>
<li><b>Stornierungs Cool Off Period (Sekunden)</b></li>
</ul>';
$string['profeatures:conditionssettings'] = '<ul>
<li><b>Seitenweite Konfiguration der Verfügbarkeitsbedingungen des Buchungsprozesses (relative Buchungszeiten, SQL-Verfügbarkeitsfilter, Umgang mit überlappenden Buchungen u.v.m.)</b></li>
</ul>';
$string['profeatures:duplicationrestoreoption'] = '<ul>
<li><b>Moodle-Kurs duplizieren, wenn eine Buchungsoption dupliziert wird</b></li>
</ul>';
$string['profeatures:enablefavoritestoggle'] = '<ul>
<li>Nutzer:innen können Buchungsoptionen mit einem Stern-Symbol als Favoriten markieren.</li>
<li>Pro Buchungsinstanz kann ein persönlicher Tab "Meine Favoriten" aktiviert werden.</li>
</ul>';
$string['profeatures:overbooking'] = '<ul>
<li><b>Überbuchen erlauben</b></li>
</ul>';
$string['profeatures:pollurltemplateheading'] = '<ul>
<li><b>Vorlage für Umfragelink definieren</b></li>
</ul>';
$string['profeatures:priceformula'] = '<ul>
<li><b>Eine Preisformel verwenden, um Preise automatisch berechnen zu können</b></li>
<li><b>Einheitenfaktor anwenden</b></li>
<li><b>Preise runden (Preisformel)</b></li>
</ul>';
$string['profeatures:progressbars'] = '<ul>
<li><b>Fortschrittsbalken für bereits vergangene Zeit anzeigen</b></li>
<li><b>Fortschrittsbalken können ausgeklappt werden</b></li>
</ul>';
$string['profeatures:selflearningcourse'] = '<ul>
<li><b>Buchungsoptionen mit fixer Dauer aktivieren (z.B. für Selbstlernkurse)</b></li>
<li><b>Benutzerdefinierten Namen vergeben (z.B. "Selbstlernkurs")</b></li>
</ul>';
$string['profeatures:shortcodes'] = '<ul>
<li><b>Shortcodes verwenden, um Buchungsoptionen auf beliebigen Seiten anzuzeigen</b></li>
</ul>';
$string['profeatures:slotbooking'] = '<ul>
<li><b>Jede Buchungsoption als flexible Slot-Buchung anbieten</b></li>
<li><b>Teilnehmende Termine in Listen- oder Kalenderansicht auswählen lassen</b></li>
<li><b>Erweiterte Slot-Regeln wie benutzerdefinierte Dauer und Prüferauswahl nutzen</b></li>
</ul>';
$string['profeatures:subbookings'] = '<ul>
<li><b>Zusatzbuchungen aktivieren</b></li>
</ul>';
$string['profeatures:tabwhatsnew'] = '<ul>
<li><b>Eigener Tab für kürzlich sichtbar geschaltene (oder neu veröffentlichte) Buchungsoptionen</b></li>
<li><b>Anzahl der Tage, wie lange eine Buchungsoption als "neu" gilt, kann eingestellt werden</b></li>
<li><b>Tab kann individuell benannt werden.</b></li>
</ul>';
$string['profeatures:teachers'] = '<ul>
<li><b>Fügen Sie Links zu Trainer:innen-Seiten hinzu</b></li>
<li><b>Einloggen für Trainer:innen-Seiten nicht notwendig</b></li>
<li><b>Allen Nutzer:innen werden immer die E-Mail-Adressen der Trainer:innen angezeigt</b></li>
<li><b>E-Mail-Adressen von Trainer:innen, bei denen gebucht wurde, anzeigen</b></li>
<li><b>Trainer:innen können mit ihrem eigenen E-Mail-Client E-Mails an gebuchte Nutzer:innen senden</b></li>
<li><b>Rolle für Trainer:innen einer Buchungsoption festlegen</b></li>
</ul>';
$string['profeatures:unenroluserswithoutaccess'] = '<ul>
<li><b>Buchungen von Nutzer:innen löschen, die keinen Zugang zum Kurs mehr haben, in dem sich die Buchung befindet.</b></li>
</ul>';
$string['profilepicture'] = 'Profilbild';
$string['progressbars'] = 'Fortschrittsbalken für bereits vergangene Zeit <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['progressbars_desc'] = 'Mit diesem Feature erhalten Sie eine visuelle Darstellung der bereits vergangenen Zeit von Buchungsoptionen.';
$string['progressbarscollapsible'] = 'Fortschrittsbalken können ausgeklappt werden';
$string['prolicensefeatures'] = 'Sie benötigen Booking PRO, um dieses Feature nutzen zu können. Durch den Kauf einer Pro-Lizenz können Sie die folgenden Funktionen nutzen:';
$string['proversion:extraviews'] = 'Mit Booking PRO können Sie weitere Ansichten aktivieren (z.B. Kartenansicht oder Listanansicht mit Bildern).';
$string['proversiononly'] = 'Nur in der PRO-Version verfügbar.';
$string['purgecacheactionbefore'] = 'Leert den Cache bevor die Iteration über die Shortcodes beginnt';
$string['purgecacheactioninbetween'] = 'Leert den Cache vor der jeder Ausführung eines Shortcodes';
$string['qrenrollink'] = "QR Code von Einschreibelink";
$string['qrid'] = "QR Code von Id";
$string['qrusername'] = "QR Code von Nutzer/innenname";
$string['question'] = "Frage";
$string['ratings'] = 'Bewertung der Buchungsoption';
$string['ratingsuccessful'] = 'Die Bewertungen wurden erfolgreich aktualisiert';
$string['reallydeleteaction'] = 'Wirklich löschen?';
$string['reason'] = 'Grund';
$string['recalculateall'] = 'Alle Preise der Instanz mit Formel neu berechnen';
$string['recalculateprices'] = 'Preise mit Formel neu berechnen';
$string['recentupdatescountlabel'] = '{$a->filteredrecords} von {$a->totalrecords} Bearbeitungen gefunden';
$string['recommendedin'] = "Shortcode um Buchungsoptionen in bestimmten Kursen zu empfehlen.
 Legen Sie ein neues benutzerdefiniertes Feld für Buchungsoptionen mit dem Kurznamen 'recommendedin' an.
 In einer Buchungsoption setzen Sie nun den Wert dieses Feldes auf 'course1', wenn Sie die Buchungsoption
 im Course 1 (course1) empfehlen wollen.";
$string['recordsimported'] = 'Buchungsoptionen importiert via CSV';
$string['recordsimporteddescription'] = '{$a} Buchungsoptionen importiert via CSV';
$string['recreategroup'] = 'Gruppe erneut anlegen und Nutzer:innen der Gruppe zuordnen';
$string['recurringactioninfo'] = 'Diese Aktion wird ausgeführt, wenn Sie das Formular absenden (indem Sie auf "Speichern" klicken). <b>Achtung!</b> Diese Aktion kann nicht rückgängig gemacht werden.';
$string['recurringchildoptions'] = 'Abgeleitete Buchungsoptionen dieser Buchungsoption:';
$string['recurringheader'] = '<i class="fa fa-fw fa-repeat" aria-hidden="true"></i>&nbsp;Wiederkehrende Optionen';
$string['recurringmultiparenting'] = 'Wiederholende Optionen von selber Vorlage erzeugen';
$string['recurringmultiparenting_desc'] = 'Wenn eine Buchungsoptions bereits Vorlage für folgende Optionen ist, soll es möglich sein, aus ihrer Grundlage noch weitere zu generieren?';
$string['recurringnotpossibleinfo'] = '<div class="alert alert-info" role="alert">
    Für diese Buchungsoption können keine Wiederkehrenden Optionen erstellt werden, weil sie selbst von einer anderen Buchungsoption abgeleitet ist.
    </div>';
$string['recurringoptions'] = 'Wiederkehrende Buchungs Optionen';
$string['recurringparentoption'] = 'Vorlage dieser Buchungsoption:';
$string['recurringsameparentoptions'] = 'Buchungsoption(en) mit gleicher Vorlage:';
$string['recurringsaveinfo'] = '<div class="alert alert-info" role="alert">
                                <strong>Achtung:</strong> Bitte speichern Sie allfällige Änderungen bevor Sie wiederkehrende Buchungsoption anlegen. Ihre Änderungen werden sonst in den neuen Buchungen nicht übernommen.
                                </div>';
$string['recurringselectapplysiblings'] = 'Sollen diese Änderungen auch für alle folgenden Buchungsoptionen mit der gleichen Vorlage übernommen werden?';
$string['recurringsettingsheader'] = 'Wiederkehrende Buchungsoptionen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['recurringsettingsheader_desc'] = 'Einstellungen für Wiederkehrende Optionen und ihre Vorlagen';
$string['redirectonlogintocourse'] = 'Weiterleitung von nicht eingeloggten Nutzern zum Kurs';
$string['redirectonlogintocourse_desc'] = 'Falls aktiviert, werden Nutzer nach dem Login zum gebuchten Kurs weitergeleitet, anstatt zur Buchungsdetailseite.';
$string['relatedcourseidneeded'] = 'Aufgrund Ihrer Verfügbarkeits-Einstellungen muss ein verknüpfter Moodle-Kurs angegeben werden.';
$string['reminder1sent'] = 'Erste Benachrichtigung versendet';
$string['reminder2sent'] = 'Zweite Benachrichtigung versendet';
$string['reminderslot'] = 'Der gebuchte Slot, um den es in dieser Erinnerung geht (Datum, Beginn und Ende). Nur in Regeln mit dem Datumsfeld "Beginn jedes gebuchten Slots".';
$string['reminderteachersent'] = 'Benachrichtigung an Trainer:in versendet';
$string['removeafterminutes'] = 'Aktivitätsabschluss nach N Minuten entfernen';
$string['removeoptionfromfavorites'] = 'Aus Favoriten entfernen';
$string['removeresponses'] = 'Alle Buchungen löschen';
$string['removeuseronunenrol'] = 'Nutzer/in von Buchungsoption autom. entfernen wenn diese/r aus dem dazugehörenden Moodle-Kurs ausgetragen wurde?';
$string['reoccurringdatestring'] = 'Wochentag, Start- und Endzeit (Tag, HH:MM - HH:MM)';
$string['reoccurringdatestring_help'] = 'Geben Sie einen Text in folgendem Format ein:
    "Tag, HH:MM - HH:MM", z.B. "Montag, 10:00 - 11:00" oder "So 09:00-10:00" oder "Block" bzw. "Blockveranstaltung.';
$string['reoccurringdatestringerror'] = 'Geben Sie einen Text in folgendem Format ein:
    Tag, HH:MM - HH:MM oder "Block" bzw. "Blockveranstaltung."';
$string['repeatthisbooking'] = 'Diese Option wiederholen';
$string['report1deprecated'] = 'Die Seite „Buchungen verwalten“ ist veraltet und wird in einer zukünftigen Version entfernt.';
$string['report1deprecationwarning'] = 'Diese Seite wird demnächst durch eine modernisierte Version ersetzt: <a href="{$a}">Buchungstracker - Jetzt ausprobieren!</a>';
$string['report2breadcrumbs'] = 'Bookings-Tracker-Navigation';
$string['report2columnsconfighint'] = 'Die hier angezeigten Spalten können in den <a href="{$a->url}">Einstellungen der Buchungsinstanz</a> unter "{$a->section}" &gt; "{$a->field}" angepasst werden.';
$string['report2gotoscopepage'] = '"{$a}" in neuem Tab öffnen';
$string['report2labelcourse'] = 'Moodle-Kurs';
$string['report2labelinstance'] = 'Buchungsinstanz';
$string['report2labeloption'] = 'Buchungsoption';
$string['report2labeloptiondate'] = 'Termin';
$string['report2labelsystem'] = 'Gesamte Seite';
$string['report2showoptiondetails'] = 'Berichtsdetails für {$a} anzeigen';
$string['reportfields'] = 'Felder reportieren';
$string['reportremindermessage'] = '{bookingdetails}';
$string['reportremindersubject'] = 'Erinnerung: Ihr gebuchter Kurs';
$string['reportrequirecourselogin'] = 'Kurs-Login für die Liste der gebuchten Nutzer:innen erforderlich';
$string['reportrequirecourselogin_desc'] = 'Wenn aktiviert (Standard), müssen Nutzer:innen im Kurs eingeschrieben sein (oder der Kurs muss Gastzugang erlauben), um die Liste der gebuchten Nutzer:innen (report.php) zu öffnen. Wenn deaktiviert, reicht ein Login auf der Seite; die Rechteprüfungen der Liste gelten weiterhin, es sehen sie also nur Trainer:innen der Buchungsoption oder Nutzer:innen mit den nötigen Rechten.';
$string['requirepreviousoptionstobebooked'] = 'Einschränkung aktivieren: Vorangegangene Buchungsoption muss gebucht sein, damit die folgende buchbar wird.';
$string['reserveddeleted'] = 'Reservierte Nutzer:in gelöscht';
$string['reservedusers'] = 'Kurzfristige Reservierungen';
$string['reset'] = 'Zurücksetzen';
$string['responses'] = 'Buchungen';
$string['responsesfields'] = 'Felder in der Teilnehmer:innen-Liste';
$string['responsesto'] = 'Buchungen zu {$a} ';
$string['responsible'] = 'Zuständig';
$string['responsiblecontact'] = 'Zuständige Kontaktperson(en)';
$string['responsiblecontact_help'] = 'Geben Sie eine zuständige Kontaktperson(en) an. Dies sollte jemand anderer als der/die Lehrer/in sein.';
$string['responsiblecontactcanedit'] = 'Kontaktpersonen das Editieren erlauben';
$string['responsiblecontactcanedit_desc'] = 'Aktivieren Sie diese Einstellung, um es Kontaktpersonen zu erlauben,
die Buchungsoptionen, bei denen Sie eingetragen sind, zu editieren und Teilnehmer:innen-Listen einzusehen.<br>
<b>Wichtig:</b> Die Kontaktperson braucht zusätzlich das Recht <b>mod/booking:editownoption</b>.';
$string['responsiblecontactenroltocourse'] = 'Kontaktperson in verbundenen Moodle-Kurs einschreiben';
$string['responsiblecontactenroltocourse_desc'] = 'Bitte definieren Sie auch die Rolle, die die Kontaktperson im verbundenen Moodle-Kurs haben soll.';
$string['responsiblecontacts'] = 'Zuständige Kontaktperson(en) der Buchungsoption, dargestellt als "Vorname Nachname (E-Mail)".';
$string['responsiblecontactshowfirstteacher'] = 'Auf der Detailseite die erste Trainer:in als Kontaktperson anzeigen, falls keine Kontaktperson gesetzt ist.';
$string['restresponse'] = "rest_response";
$string['restrictanswerperiodclosing'] = 'Buchen nur <b>bis zu</b> einem bestimmten Zeitpunkt ermöglichen';
$string['restrictanswerperiodopening'] = 'Buchen erst <b>ab</b> einem bestimmten Zeitpunkt ermöglichen';
$string['restrictavailabilityforinstance'] = 'Verfügbarkeit von Buchungsinstanzen auf Buchungsoptionen anwenden';
$string['restrictavailabilityforinstance_desc'] = 'Wenn Sie dieses Feature aktivieren und ihre Buchungsinstanz nur unter bestimmten Voraussetzungen verfügbar ist,
werden diese Voraussetzungen auch auf die in der Buchungsinstanz enthaltenen Buchungsoptionen angewendet (dies kann z.B. hilfreich sein, wenn Sie Shortcodes wie [courselist] verwenden).';
$string['restscriptexecuted'] = 'Nach dem Rest-Skript Aufruf';
$string['restscriptfailed'] = 'Skript konnte nicht ausgeführt werden';
$string['restscriptsuccess'] = 'Rest Skript Ausführung';
$string['resultofcohortorgroupbooking'] = '<p>Die Buchung der globalen Gruppen hat folgendes Ergebnis gebracht:</p>
<ul>
<li>{$a->sumcohortmembers} Nutzer:innen in den ausgewählten globalen Gruppen gefunden</li>
<li>{$a->sumgroupmembers} Nutzer:innen in den ausgewählten Kursgruppen gefunden</li>
<li>{$a->subscribedusers} Nutzer:innen wurden erfolgreich für die Option gebucht</li>
</ul>';
$string['returnurl'] = "Adresse für Rückkehr";
$string['reviewed'] = 'Kontrolliert';
$string['rootcategory'] = 'Übergeordnete Kategorie';
$string['roundpricesafterformula'] = 'Preise runden (Preisformel)';
$string['roundpricesafterformula_desc'] = 'Preise auf ganze Zahlen runden (mathematisch), nachdem die <strong>Preisformel</strong> angewandt wurde.';
$string['rowupdated'] = 'Zeile wurde aktualisiert.';
$string['rulecustomprofilefield'] = 'Benutzerdefiniertes User-Profilfeld';
$string['rulecustomprofilefieldofdeputy'] = 'Benutzerdefiniertes User-Profilfeld Stellvertretung';
$string['rulecustomprofilefieldsupervisor'] = 'Benutzerdefiniertes User-Profilfeld Vorgesetze(r)';
$string['ruledatefield'] = 'Datumsfeld';
$string['ruledays'] = 'Anzahl Tage';
$string['ruledaysbefore'] = 'Reagiere n Tage vor/nach einem bestimmten Datum';
$string['ruledaysbefore_desc'] = 'Wählen Sie die Anzahl der Tage in Bezug zu einem gewissen Datum einer Buchungsoption aus.';
$string['ruleevent'] = 'Event';
$string['ruleeventcondition'] = 'Führe aus wenn...';
$string['rulemailtemplate'] = 'E-Mail-Vorlage';
$string['rulename'] = "Eigener Name der Regel";
$string['ruleoperator'] = 'Operator';
$string['ruleoptionfield'] = 'Buchungsoptionsfeld, das verglichen werden soll';
$string['ruleoptionfieldaddress'] = 'Adresse (address)';
$string['ruleoptionfieldbookingclosingtime'] = 'Ende der erlaubten Buchungsperiode (bookingclosingtime)';
$string['ruleoptionfieldbookingopeningtime'] = 'Beginn der erlaubten Buchungsperiode (bookingopeningtime)';
$string['ruleoptionfieldcourseendtime'] = 'Ende (courseendtime)';
$string['ruleoptionfieldcoursestarttime'] = 'Beginn (coursestarttime)';
$string['ruleoptionfieldfilter'] = 'Nur für Buchungsoptionen mit diesem Feld';
$string['ruleoptionfieldfilter_help'] = 'Optional kann diese Regel auf Buchungsoptionen eingeschränkt werden, die in einem bestimmten Feld einen bestimmten Wert haben.
Es können sowohl Standardfelder als auch benutzerdefinierte Felder (Buchungsoptionsfelder) verwendet werden.
Wählen Sie "Kein Filter", wenn die Regel wie bisher für alle Buchungsoptionen gelten soll.
Der Wert wird ein zweites Mal direkt vor der Ausführung der Aktion (z.B. dem Versand der E-Mail) überprüft.';
$string['ruleoptionfieldfilternofilter'] = 'Kein Filter (Regel gilt für alle Buchungsoptionen)';
$string['ruleoptionfieldfiltervalue'] = 'Wert des Feldes';
$string['ruleoptionfieldfiltervalue_help'] = 'Bei der Überprüfung wird nicht zwischen Groß- und Kleinschreibung unterschieden. Bei benutzerdefinierten Feldern, die mehrere Werte enthalten können, verwenden Sie bitte den Operator "beinhaltet".';
$string['ruleoptionfieldidentifier'] = 'Eindeutiger Bezeichner (identifier)';
$string['ruleoptionfieldlocation'] = 'Ort (location)';
$string['ruleoptionfieldoperatorcontains'] = 'beinhaltet';
$string['ruleoptionfieldoperatorempty'] = 'Feld ist leer';
$string['ruleoptionfieldoperatorequals'] = 'hat genau diesen Wert';
$string['ruleoptionfieldoperatornotcontains'] = 'beinhaltet nicht';
$string['ruleoptionfieldoperatornotempty'] = 'Feld ist nicht leer';
$string['ruleoptionfieldoperatornotequals'] = 'hat nicht genau diesen Wert';
$string['ruleoptionfieldoptiondatestarttime'] = 'Beginn eines jeden Termins';
$string['ruleoptionfieldpollurl'] = 'Umfragelink (pollurl)';
$string['ruleoptionfieldpollurlteachers'] = 'Umfragelink für Trainer:innen (pollurlteachers)';
$string['ruleoptionfieldselflearningcourseenddate'] = 'Enddatum eines Selbstlernkurses';
$string['ruleoptionfieldslotstarttime'] = 'Beginn jedes gebuchten Slots';
$string['ruleoptionfieldtext'] = 'Name der Buchungsoption (text)';
$string['ruleoptionfieldtype'] = 'Art der Buchungsoption (type): 0 = Standard, 1 = Selbstlernkurs, 2 = Slot-Buchung';
$string['rulereactonchangeevent_desc'] = 'Für das "Buchungsoption aktualisiert" Event können Sie Ihre Einstellungen hier ändern: <a href="{$a}">Einstellungen</a>';
$string['rulereactonevent'] = 'Reagiere auf Ereignis';
$string['rulereactonevent_desc'] = 'Wählen Sie ein Ereignis aus, durch das die Regel ausgelöst werden soll.<br>
<b>Tipp:</b> Verwenden Sie den Platzhalter <code>{eventdescription}</code> um eine Beschreibung des Ereignisses anzuzeigen.';
$string['rulereactoneventaftercompletion'] = "Anzahl der Tage nach dem Ende der Buchungsoption, in denen die Regel weiterhin gilt";
$string['rulereactoneventaftercompletion_help'] = "Feld leer lassen oder auf 0 setzen, wenn die Aktion unbegrenzt gelten soll. Sie können negative Zahlen eingeben, damit die Regel bereits vor dem Kursende ausgesetzt wird.";
$string['rulereactoneventcancelrules'] = 'Diese Regel aussetzen';
$string['rulesendmailcpf'] = '[Vorschau] E-Mail versenden an User:in mit benutzerdefiniertem Feld';
$string['rulesendmailcpf_desc'] = 'Wählen Sie ein Event aus, auf das reagiert werden soll. Legen Sie eine E-Mail-Vorlage an
(Sie können auch Platzhalter wie {bookingdetails} verwenden) und legen Sie fest, an welche Nutzer:innen die E-Mail versendet werden soll.
Beispiel: Alle Nutzer:innen, die im benutzerdefinierten Feld "Studienzentrumsleitung" den Wert "SZL Wien" stehen haben.';
$string['rulesheader'] = '<i class="fa fa-fw fa-pencil-square" aria-hidden="true"></i>&nbsp; Regeln';
$string['rulesincontextglobalheader'] = '<a href="{$a}" target="_blank">Globale Regeln</a>';
$string['rulesincontextheader'] = '<a href="{$a->rulesincontexturl}" target="_blank">Regeln in Buchungsinstanz "{$a->bookingname}"</a>';
$string['rulesnotfound'] = 'Keine Regeln für diese Buchungsoption gefunden';
$string['rulespecifictime'] = 'Reagiere zu definiertem Zeitpunkt vor/nach einem bestimmten Datum';
$string['rulespecifictime_desc'] = 'Wählen Sie den Zeitraum vor/nach einem gewissen Datum einer Buchungsoption aus.';
$string['rulespecifictimeafter'] = 'Nach';
$string['rulespecifictimebefore'] = 'Vor';
$string['rulespecifictimebeforeafter'] = 'Vor oder nach dem gewählten Datum?';
$string['rulespecifictimebeforeafter_help'] = 'Wenn die gewählte Zeitspanne 0 ist, macht es keinen Unterschied, was sie hier auswählen.';
$string['rulespecifictimeduration'] = 'Zeitraum vor/nach dem gewählten Datumsfeld';
$string['rulessettings'] = "Einstellungen für Regeln";
$string['rulessettingsdesc'] = 'Einstellungen, die für die <a href="{$a}">Funktion Buchungs Regeln</a> gelten.';
$string['ruletemplatebookingoptioncompleted'] = "Template - Buchungsoption abgeschlossen mit Umfrage";
$string['ruletemplatebookingoptioncompletedbody'] = "Sie haben die folgende Buchungsoption abgeschlossen:<br>{bookingdetails}<br> Bitte nehmen Sie an der Umfrage teil:<br><br>Link zur Umfrage: {pollurl} <br> Zum Kurs: {courselink}<br>Alle Buchungsoptionen ansehen: {bookinglink}";
$string['ruletemplatebookingoptioncompletedsubject'] = "Buchungsoption abgeschlossen";
$string['ruletemplatebookingoptionuncompleted'] = "Template - Buchungsoption abgeschlossen rückgängig gemacht";
$string['ruletemplatebookingoptionuncompletedbody'] = "Der Abschluss für die folgende Buchungsoption wurde rückgängig gemacht:<br>{bookingdetails}";
$string['ruletemplatebookingoptionuncompletedsubject'] = "Buchungsoption abgeschlossen rückgängig gemacht";
$string['ruletemplateconfirmbooking'] = "Template - Bestätige Buchung";
$string['ruletemplateconfirmbookingbody'] = "Sehr geehrte/r {firstname} {lastname},<br>Vielen Dank für Ihre Buchung<br>{bookingdetails}<br>Alles Gute!";
$string['ruletemplateconfirmbookingsubject'] = "Sie haben erfolgreich gebucht";
$string['ruletemplateconfirmwaitinglist'] = "Template - Bestätigung Wartelistenplatz";
$string['ruletemplateconfirmwaitinglistbody'] = "Sehr geehrte/r {firstname} {lastname},<br>Sie befinden sich auf der Warteliste<br>{bookingdetails}<br>Alles Gute!";
$string['ruletemplateconfirmwaitinglistsubject'] = "Sie befinden sich auf der Warteliste";
$string['ruletemplatecourseupdate'] = "Template - Update";
$string['ruletemplatecourseupdatebody'] = "Das ist neu:<br>{changes}<br>Klicken Sie auf den folgenden Link um die Änderung(en) und eine Übersicht über alle Buchungen zu sehen: {bookinglink}";
$string['ruletemplatecourseupdatesubject'] = "Ihre Buchung \"{title}\" hat sich geändert.";
$string['ruletemplatedaysbefore'] = "Template - Benachrichtigung n Tage vor Beginn";
$string['ruletemplatedaysbeforebody'] = "Ihre Buchung startet in einigen Tagen:<br>{bookingdetails} <br> Um eine Übersicht über alle Buchungen zu erhalten, klicken Sie auf den folgenden Link: {bookinglink}<br> Hier geht's zum Kurs: {courselink}";
$string['ruletemplatedaysbeforesubject'] = "Ihr Kurs fängt in einigen Tagen an";
$string['ruletemplatepaymentconfirmation'] = "Template - Zahlung der Buchung bestätigt";
$string['ruletemplatepaymentconfirmationbody'] = "Vielen Dank für Ihre Buchung!<br>Ihre Buchung {Title} mit dem Preis: {price} wurde erfolgreich gebucht.<br>Hier ist der der Bestätigungslink:<br>{bookingconfirmationlink}<br>Hier geht's zum Kurs:<br>{courselink}<br>Mit freundlichen Grüßen";
$string['ruletemplatepaymentconfirmationsubject'] = "Zahlung von {Title} bestätigt";
$string['ruletemplateselectusersuseradded'] = 'Template - Benutzer:in zu "Nur bestimmte Benutzer:in(nen) dürfen buchen" hinzugefügt';
$string['ruletemplateselectusersuseraddedbody'] = 'Guten Tag {firstname} {lastname},<br>Sie wurden zu den Personen hinzugefügt, die "{title}" buchen dürfen:<br>{bookingdetails}<br>Hier können Sie buchen: {bookingoptiondetaillink}';
$string['ruletemplateselectusersuseraddedsubject'] = 'Sie können "{title}" jetzt buchen';
$string['ruletemplatesessionreminders'] = 'Template - E-Mail vor jedem Termin';
$string['ruletemplatesessionremindersbody'] = 'Guten Tag {firstname} {lastname},<br>der nächste Termin von "{title}" startet bald:<br><br>{bookingdetails}';
$string['ruletemplatesessionreminderssubject'] = 'Ein neuer Termin von "{Title}" startet bald';
$string['ruletemplateslotmovedparticipant'] = "Template - Slot verschoben - Mail an die teilnehmende Person";
$string['ruletemplateslotmovedparticipantbody'] = "<p>Hallo {firstname},</p><p>Ihr Termin in {title} wurde verschoben.</p><p>Bisher: {slotsmovedfrom}<br>Neu: {slotsmovedto}</p><p>{slotmovereason}</p>";
$string['ruletemplateslotmovedparticipantsubject'] = "Ihr Termin wurde verschoben";
$string['ruletemplateslotmovedteacher'] = "Template - Slot verschoben - Mail an Trainer:innen";
$string['ruletemplateslotmovedteacherbody'] = "<p>Hallo {firstname},</p><p>der Termin von {firstnamerelated} {lastnamerelated} in {title} wurde verschoben.</p><p>Bisher: {slotsmovedfrom}<br>Neu: {slotsmovedto}</p><p>{slotmovereason}</p>";
$string['ruletemplateslotmovedteachersubject'] = "Ein Termin wurde verschoben: {firstnamerelated} {lastnamerelated}";
$string['ruletemplatetrainercancellation'] = "Template - Absage Buchungsoption - Mail an Trainer/innen";
$string['ruletemplatetrainercancellationbody'] = "Guten Tag {firstname} {lastname},<br>leider musste folgende Veranstaltung abgesagt werden:<br>Veranstaltung: {Title}<br>Mit freundlichen Grüßen";
$string['ruletemplatetrainercancellationsubject'] = "Absage von {Title}";
$string['ruletemplatetrainerpoll'] = "Template - Trainer/innen Umfrage n Tage nach Ende";
$string['ruletemplatetrainerpollbody'] = "Bitte nehmen Sie an der Umfrage teil. <br><br>Link zur Umfrage: {pollurlteachers}";
$string['ruletemplatetrainerpollsubject'] = "Umfrage";
$string['ruletemplatetrainerreminder'] = "Template - Trainer/innen Benachrichtigung n Tage vor Beginn";
$string['ruletemplatetrainerreminderbody'] = "Ihre Kurs startet in einigen Tagen:<br>{bookingdetails}<br>Sie haben {numberparticipants} gebuchte Teilnehmer:innen und {numberwaitinglist} Personen auf der Warteliste.<br>Um eine Übersicht über alle Buchungen zu erhalten, klicken Sie auf den folgenden Link:<br>{bookinglink}<br>Hier geht's zum Kurs: {courselink}";
$string['ruletemplatetrainerremindersubject'] = "Ihr Kurs startet in einigen Tagen";
$string['ruletemplateusercancellation'] = "Template - Absage Buchungsoption - Mail an Teilnehmer/innen";
$string['ruletemplateusercancellationbody'] = "Guten Tag {firstname} {lastname},<br>leider musste folgende Veranstaltung abgesagt werden:<br>Veranstaltung: {Title}<br>Mit freundlichen Grüßen";
$string['ruletemplateusercancellationsubject'] = "Absage von {Title}";
$string['ruletemplateuserpoll'] = "Template - Teilnehmer/innen Umfrage n Tage nach Ende";
$string['ruletemplateuserpollbody'] = "Bitte nehmen Sie an der Umfrage teil:<br>Link zur Umfrage: {pollurl}";
$string['ruletemplateuserpollsubject'] = "Umfrage";
$string['ruletemplateuserstorno'] = "Template - Teilnehmer/innen Storno";
$string['ruletemplateuserstornobody'] = "Hallo {participant},<br>Sie wurden erfolgreich von {title} abgemeldet.";
$string['ruletemplateuserstornosubject'] = "Stornierung";
$string['ruleuserprofilefieldchanged'] = 'Benutzerdefiniertes Nutzerprofilfeld geändert';
$string['ruleuserprofilefieldchanged_help'] = 'Die Regel reagiert, wenn sich dieses benutzerdefinierte Nutzerprofilfeld einer Person auf einen Wert ändert, der dem Operator und dem unten eingegebenen Wert entspricht (z.B. "ist größer als 3": Die Regel reagiert bei einer Änderung von 2 auf 5, aber nicht von 4 auf 5). Zahlen werden als Zahlen verglichen, alles andere als Text. Sie wird einmal für jede Buchungsoption ausgeführt, in der diese Person bereits gebucht oder auf der Warteliste ist. Änderungen anderer Felder oder auf andere Werte werden ignoriert. Es werden nur Änderungen erkannt, die nach dem Speichern dieser Regel erfolgen: Beim Speichern der Regel wird der aktuelle Wert des Felds für alle Nutzer:innen gemerkt.';
$string['ruleuserprofilefieldchangedoperatorgreater'] = 'ist größer als (Text oder Zahl)';
$string['ruleuserprofilefieldchangedoperatorless'] = 'ist kleiner als (Text oder Zahl)';
$string['ruleuserprofilefieldchangedprice'] = 'Preis der Buchungsoption für die Person';
$string['ruleuserprofilefieldchangedprice_help'] = 'Schränken Sie die Regel auf Buchungsoptionen mit einem bestimmten Preis ein. Es gilt der Preis, den die Person mit dem neuen Wert des Profilfelds zu bezahlen hat (z.B. die neue Preiskategorie). Buchungsoptionen ohne Preis für die Person entsprechen nur "Keine Einschränkung".';
$string['ruleuserprofilefieldchangedpriceamount'] = 'Betrag';
$string['ruleuserprofilefieldchangedpriceany'] = 'Keine Einschränkung';
$string['ruleuserprofilefieldchangedpriceequals'] = 'ist gleich';
$string['ruleuserprofilefieldchangedpricegreater'] = 'ist größer als';
$string['ruleuserprofilefieldchangedpriceless'] = 'ist kleiner als';
$string['ruleuserprofilefieldchangedstatus'] = 'Buchungsstatus der Person';
$string['ruleuserprofilefieldchangedstatusbooked'] = 'Gebucht';
$string['ruleuserprofilefieldchangedstatusboth'] = 'Gebucht oder auf der Warteliste';
$string['ruleuserprofilefieldchangedstatuswaitinglist'] = 'Auf der Warteliste';
$string['ruleuserprofilefieldchangedvalue'] = 'Feld ändert sich auf diesen Wert';
$string['rulevalue'] = 'Wert';
$string['sameday'] = 'Selber Tag';
$string['saturday'] = 'Samstag';
$string['save'] = 'Speichern';
$string['saveinstanceastemplate'] = 'Buchung als Vorlage hinzufügen';
$string['savenewtagtemplate'] = 'Speichern';
$string['savingoptiondatewentwrong'] = 'Beim Speichern der Termine dieser Buchungsoption ist ein Fehler aufgetreten.';
$string['sccartdescription'] = "Beschreibung im Shopping Cart";
$string['sccartdescription_desc'] = "Beschreibung, die im Shopping Cart angezeigt wird. Felder der Buchungsoption können mit Platzhaltern eingefügt werden, z.B. {location}";
$string['scgfbookgroupscohorts'] = 'Globale Gruppe(n) oder Gruppe(n) buchen';
$string['scgfcohortheader'] = 'Globale Gruppe (Kohorte) buchen';
$string['scgfgroupheader'] = 'Gruppe aus dem Kurs buchen';
$string['scgfselectcohorts'] = 'Globale Gruppe(n) wählen';
$string['scgfselectgroups'] = 'Gruppe(n) auswählen';
$string['scgfsyncheader'] = 'Automatische Synchronisierung';
$string['sch_allowinstallment'] = 'Ratenzahlung erlauben';
$string['sch_allowrebooking'] = 'Umbuchen erlauben';
$string['scheduledmails'] = 'Geplante E-Mails';
$string['scheduledmailscleanupinvalidbody'] = 'Überprüft alle aktuell aufgelisteten geplanten E-Mails und löscht alle Einträge mit dem Status "Nein".';
$string['scheduledmailscleanupinvalidsubmit'] = 'Ungültige Einträge löschen';
$string['scheduledmailscleanupinvalidtitle'] = 'Ungültige geplante E-Mails löschen';
$string['screstoreitemfromreserved'] = 'Reservierte Items automatisch in den Warenkorb legen';
$string['screstoreitemfromreserved_desc'] = 'Dadurch werden Artikel nach dem Löschen des Caches wieder automatisch in den Warenkorb der Nutzer:innen gelegt';
$string['search'] = 'Suche...';
$string['search:activity'] = 'Buchungsinstanzen';
$string['search:bookingoption'] = 'Buchungsoptionen';
$string['search:subbooking'] = 'Zusatzbuchungen';
$string['searchdate'] = 'Datum';
$string['searchname'] = 'Vorname';
$string['searchoptionsfound'] = '{$a} Option(en) gefunden.';
$string['searchoptionsfoundpastonly'] = 'Keine bevorstehende Buchungsoption; {$a} bereits vergangene Option(en) gefunden.';
$string['searchoptionsnotfound'] = 'Keine passenden Buchungsoptionen gefunden.';
$string['searchprioritycolumns'] = 'Priorität der Suchergebnisse';
$string['searchprioritycolumns:add'] = 'Spalte hinzufügen';
$string['searchprioritycolumns:choose'] = 'Spalte wählen...';
$string['searchprioritycolumns:empty'] = 'Keine Priorität: Die Suchergebnisse behalten die Sortierung der Tabelle.';
$string['searchprioritycolumns:invalid'] = 'Unbekannte Spalten: {$a}. Verwenden Sie Felder von Buchungsoptionen (z. B. titleprefix, text, location) oder Kurznamen von benutzerdefinierten Buchungsfeldern, durch Beistriche getrennt.';
$string['searchprioritycolumns_help'] = 'Legt die Reihenfolge der Ergebnisse fest, während in der Tabelle der Buchungsoptionen gesucht wird. Die Ergebnisse werden in Gruppen angezeigt: zuerst die Buchungsoptionen, bei denen die erste Spalte genau dem Suchtext entspricht, dann jene, bei denen die erste Spalte jedes Wort des Suchtexts enthält, danach dasselbe für die zweite Spalte usw., und am Ende alle übrigen Ergebnisse. Innerhalb einer Gruppe gilt die Sortierung der Tabelle.<br><br>Die Reihenfolge der Spalten ist ihre Priorität. Die Priorität ändert nur die Reihenfolge der Ergebnisse, sie durchsucht die Spalten nicht: Eine Spalte sollte auch Teil der Volltextsuche sein.<br><br>Das Shortcode-Argument "priority" ersetzt diese Einstellung.';
$string['searchsurname'] = 'Nachname';
$string['searchtag'] = 'Schlagwortsuche';
$string['searchwaitinglist'] = 'Auf Warteliste';
$string['select'] = "Dropdown-Menü";
$string['selectallusers'] = "Alle Nutzer:innen auswählen";
$string['selectanoption'] = 'Wählen Sie eine Buchungsoption aus!';
$string['selectatleastoneuser'] = 'Mindestens 1 Nutzer/in auswählen!';
$string['selectboactiontype'] = 'Wähle Aktion nach der Buchung';
$string['selectbookingmanager'] = 'Wähle Verwalter:in der Buchungen';
$string['selectcategory'] = 'Übergeordnete Kategorie auswählen';
$string['selectcustomfield'] = 'Benutzerdefiniertes Feld';
$string['selectdeputy'] = "Wähle Stellvertretung";
$string['selectdeputyofsupervisor'] = "Wähle Stellvertretung der Vorgesetzten";
$string['selectdeputyruledesc'] = "Wählen Sie in der oberen Auswahl das Profilfeld in dem die Moodle-ID(s) der/des Vorgesetzten vermerkt ist und in der zweiten Auswahl dann jenes seiner/ihrer Stellvertretung(en), an die die Nachricht versendet werden soll.";
$string['selected'] = 'Ausgewählt';
$string['selectelective'] = 'Wahlfach für {$a} Credits auswählen';
$string['selectfield'] = 'Auswahlliste';
$string['selectfieldofbookingoption'] = 'Bereich der Buchungsoption auswählen';
$string['selectoptionid'] = 'Eine Auswahl treffen';
$string['selectoptioninotherbooking'] = "Auswahl";
$string['selectoptionsfirst'] = "Bitte zuerst die Buchungsoptionen auswählen.";
$string['selectpresencestatus'] = 'Anwesenheitsstatus wählen';
$string['selectresponsiblecontactinbo'] = "Wähle Kontaktperson einer Buchungsoption";
$string['selectstudentinbo'] = "Wähle Nutzer:innen einer Buchungsoption";
$string['selectteacherinbo'] = "Wähle Trainer:innen einer Buchungsoption";
$string['selectteacherswithprofilefieldonly'] = 'Trainer:innen-Auswahl einschränken';
$string['selectteacherswithprofilefieldonlydesc'] = 'Nur Benutzer:innen, mit einem bestimmten Wert in einem definierten Nutzerprofilfeld können als Trainer:innen ausgewählt werden.<br>
<span class="text-danger">Hinweis: <b>Speichern und Seite neu laden</b>, um das Profilfeld zu wählen und den Wert anzugeben.</span>';
$string['selectteacherswithprofilefieldonlyfield'] = '⤷ Nutzerprofilfeld für Trainer:innen wählen';
$string['selectteacherswithprofilefieldonlyvalue'] = '⤷ Wert';
$string['selectteacherswithprofilefieldonlyvaluedesc'] = 'Geben Sie entweder den exakten Wert oder eine Bestich-getrennte Liste an Werten ein';
$string['selectuser'] = "Wähle Person";
$string['selectuserfromevent'] = "Wähle Nutzer:in vom Ereignis";
$string['selectusers'] = "Nutzer:innen direkt auswählen";
$string['selectusersfromuserfieldofeventuser'] = "Wähle Nutzer:in aus Profilfeld von Person des Events";
$string['selectusershoppingcart'] = "Wähle Nutzer:in die Ratenzahlung zu leisten hat";
$string['selectusersremoveafterbooking'] = 'Entfernen aus "Nur bestimmte Benutzer:in(nen) dürfen buchen" nach der Buchung erlauben';
$string['selectusersremoveafterbooking_desc'] = 'Wenn aktiviert, bietet die Einschränkung "Nur bestimmte Benutzer:in(nen) dürfen buchen" einer Buchungsoption die Einstellung "Benutzer:innen nach der Buchung aus der Liste entfernen" an. Nur Buchungsoptionen, die diese Einstellung verwenden, sind betroffen. Wird die Einstellung später deaktiviert, behalten Buchungsoptionen, die sie verwenden, ihre Einstellung.';
$string['selflearncoursesall'] = "Alle anzeigen";
$string['selflearncoursesnotdisplayed'] = "Keine anzeigen";
$string['selflearncoursessortingdateinfuture'] = "Sortierdatum in der Zukunft";
$string['selflearningcourse'] = 'Selbstlernkurs';
$string['selflearningcourse_help'] = 'Buchungsoptionen vom Typ "{$a}" haben eine fixe Dauer, aber keine fixen Termine. Der Kurs beginnt sobald er gebucht wurde.';
$string['selflearningcourseactive'] = 'Buchungsoptionen mit fixer Dauer aktivieren';
$string['selflearningcoursealert'] = 'Wenn ein Moodle-Kurs verbunden ist, dann werden bei Buchungsoptionen vom Typ "{$a}" die Benutzer:innen immer <b>direkt nach der Buchung</b> eingeschrieben. Die angegebene Dauer legt fest, wie lange der:die Benutzer:in im Kurs eingeschrieben bleibt.<br><br> <b>Achtung:</b> Sie können keine Termine angeben, jedoch ein <b>Sortierdatum</b> (im Abschnitt "Termine"), das für die Sortierung verwendet wird.';
$string['selflearningcoursecoursestarttime'] = 'Sortierdatum';
$string['selflearningcoursecoursestarttime_help'] = 'Dieses Datum wird ausschließlich für die Sortierung verwendet, da Buchungsoptionen vom Typ "{$a}" kein fixes Startdatum haben.';
$string['selflearningcoursecoursestarttimealert'] = 'Da Sie unter "Moodle-Kurs" die Option "{$a}" gewählt haben, können Sie hier keine Termine angeben, sondern nur ein Sortierdatum.';
$string['selflearningcoursedisplayinshortcode'] = 'Welche Selbstlernkurse sollen in Shortcodes mit zeitlicher Beschränkung angezeigt werden';
$string['selflearningcoursedisplayinshortcodedesc'] = 'Einige der pluginspezifischen Shortcodes beinhalten die Möglichkeit auf Buchungsoptionen zu filtern, die in der Zukunft liegen. Sollen in diesem Fall alle, keine oder nur Selbstlernkurse zukünftigem Sortierdatum angezeigt werden?';
$string['selflearningcoursedurationinfo'] = 'Dieser Kurs ist {$a} lang verfügbar.';
$string['selflearningcoursehideduration'] = 'Dauer für Selbstlernkurse ausblenden';
$string['selflearningcourselabel'] = 'Bezeichnung für Buchungsoptionen mit fixer Dauer';
$string['selflearningcourselabeldesc'] = 'Buchungsoptionen mit fixer Dauer, aber ohne Termine, haben die Standardbezeichnung "Selbstlernkurs". Sie können hier einen beliebigen anderen Namen für diesen Typ von Buchungsoptionen vergeben.';
$string['selflearningcourseplaceholder'] = 'Der Kurs/Das Angebot steht Ihnen ab sofort zur Verfügung.';
$string['selflearningcourseplaceholderduration'] = 'Sie haben noch {$a} Zugang.';
$string['selflearningcourseplaceholderdurationexpired'] = 'Sie haben keinen Zugang mehr.';
$string['selflearningcoursesettingsheader'] = 'Buchungsoptionen mit fixer Dauer <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['selflearningcoursesettingsheaderdesc'] = 'Dieses Feature erlaubt es Ihnen Buchungsoptionen ohne Termine, jedoch mit einer fixen Dauer anzulegen. Die Benutzer:innen werden bei der Buchung für die festgelegte Dauer in den verknüpften Moodle-Kurs eingeschrieben.';
$string['selflearningcoursetimeremaininginfo'] = 'Sie haben noch {$a} Zugriff auf diesen Kurs.';
$string['selflearningcoursetimeremaininginfoexpired'] = 'Sie haben keinen Zugang mehr.';
$string['semester'] = 'Semester';
$string['semesterend'] = 'Semesterende';
$string['semesterend_help'] = 'An welchem Tag endet das Semester?';
$string['semesterid'] = 'SemesterID';
$string['semesteridentifier'] = 'Identifikator';
$string['semesteridentifier_help'] = 'Kurztext zur Identifikation des Semesters, z.B. "ws22".';
$string['semestername'] = 'Bezeichnung';
$string['semestername_help'] = 'Geben Sie den vollen Namen des Semesters ein, z.B. "Wintersemester 2021/22"';
$string['semesters'] = 'Semester';
$string['semesterssaved'] = 'Semester wurden gespeichert';
$string['semesterssubtitle'] = 'Hier können Sie <strong>Semester, Ferien und Feiertage</strong> anlegen, ändern und löschen.
    Die Einträge werden nach dem Speichern nach ihrem <strong>Start-Datum abwärts</strong> sortiert.';
$string['semesterstart'] = 'Semesterbeginn';
$string['semesterstart_help'] = 'An welchem Tag beginnt das Semester?';
$string['send'] = 'Senden';
$string['sendcopyofmail'] = 'Eine Kopie der E-Mail senden';
$string['sendcopyofmailmessageprefix'] = 'Vorangestellter Text für die Nachricht';
$string['sendcopyofmailsubjectprefix'] = 'Vorangestellter Text für den Betreff';
$string['sendcustommsg'] = 'Persönliche E-Mail senden';
$string['sendical'] = 'ical-Datei (.ics) anhängen';
$string['sendicalcreateorcancel'] = 'Soll die ical-Datei neue Termine erstellen oder vorhandene absagen?';
$string['sendmail'] = "Sende E-Mail";
$string['sendmailheading'] = 'E-Mail an alle Trainer:innen der ausgewählten Buchungsoptionen senden';
$string['sendmailinterval'] = 'Eine Nachricht zeitversetzt an mehrere Nutzer:innen schicken';
$string['sendmailtoallbookedusers'] = 'E-Mail an alle gebuchten Nutzer:innen senden';
$string['sendmailtobooker'] = 'Buchung für andere User durchführen: Mail an User, der Buchung durchführt, anstatt an gebuchte User senden';
$string['sendmailtobooker_help'] = 'Diese Option aktivieren, um Buchungsbestätigungsmails anstatt an die gebuchten Nutzer:innen zu senden an den/die Nutzer/in senden, die die Buchung durchgeführt hat. Dies betrifft nur Buchungen, die auf der Seite "Buchung für andere Nutzer:innen durchführen" getätigt wurden';
$string['sendmailtoteachers'] = 'E-Mail an Trainer:innen senden';
$string['sendmessage'] = 'Nachricht senden';
$string['sendmessagesforinvisibleoptions'] = 'Nachrichten für unsichtbare Optionen senden';
$string['sendmessagesforinvisibleoptions_desc'] = 'Aktivieren Sie diese Einstellung, um Nachrichten auch bei unsichtbaren Buchungsoptionen zu versenden (Vorsicht: Dies könnte dazu führen, dass Benutzer:innen unerwünschte E-Mails erhalten.)';
$string['sendmessagetoresponsiblecontacts'] = 'E-Mail an Kontaktperson(en)';
$string['sendmessagetoteachers'] = 'E-Mail an Trainer:innen';
$string['sendpollurltoteachers'] = 'Umfrage-URL senden';
$string['sendreminderemail'] = 'Erinnerungs-E-Mail senden';
$string['sendreminderemailsuccess'] = 'Benachrichtigung wurde per E-Mail versandt';
$string['sendticket'] = 'Ticket senden';
$string['sendticket_desc'] = 'Sendet das Eintrittsticket der Buchungsoption an die ausgewählten Personen, mit dem Ticket-PDF im Anhang.';
$string['separatorbookingoptionsfromconditionlist'] = ' – ';
$string['session'] = 'Termin';
$string['sessionnotifications'] = 'E-Mail-Benachrichtigungen für Einzeltermine';
$string['sessionremindermailmessage'] = '<p>Erinnerung: Sie haben den folgenden Termin gebucht:</p>
<p>{$a->optiontimes}</p>
<p>##########################################</p>
<p>{$a->sessiondescription}</p>
<p>##########################################</p>
<p>Buchungsstatus: {$a->status}</p>
<p>Teilnehmer: {$a->participant}</p>
';
$string['sessionremindermailsubject'] = 'Erinnerung: Sie haben demnächst einen Kurstermin';
$string['sessionremindershint'] = 'Mit <a href="{$a}" target="_blank">Buchungsregeln</a> können Sie Benachrichtigungen für Termine einrichten';
$string['sessionremindersruleexists'] = 'Es gibt mindestens eine Buchungsregel, die für diesen Termin angewendet wird.';
$string['sessions'] = 'Termin(e)';
$string['sharedplacenoselect'] = 'Geteilt mit <a href="{$a->url}">{$a->text}</a>';
$string['sharedplaces'] = 'Geteilte Plätze';
$string['sharedplaces_help'] = 'Gebuchte Plätze einer anderen Buchungsoption werden addiert. Haben beide Optionen 10 verfügbare Plätze und nur eine wird gebucht, bleiben nur noch 9 Plätze in beiden.';
$string['sharedplacespriority'] = 'Hat Vorrang';
$string['sharedplacespriority_help'] = 'Wenn zwei verbundene Buchungsoptionen gleichzeitig freie Plätze haben, soll diese zuerst gebucht werden.';
$string['sharedplacespriorityerror'] = 'Folgende Buchungsoption hat bereits Vorrang, weshalb diese keinen Vorrang haben kann: <br> {$a}';
$string['shoppingcart'] = 'Zahlungsoptionen mit Shopping Cart Plugin definieren';
$string['shoppingcartplaceholder'] = 'Warenkorb';
$string['shortcode:cmidnotexisting'] = 'Der Kursmodul ID {$a} existiert nicht für die Aktivität Booking';
$string['shortcode:courseidnotexisting'] = 'Die Moodle Kurs Id {$a} existiert';
$string['shortcode:error'] = "Dieser Shortcode führt zu einer fehlerhaften Ausgabe. Überprüfen Sie die Parameter";
$string['shortcode:slotbookingtypemismatch'] = 'Diese Buchungsoptionen verwenden unterschiedliche Slot-Typen (z. B. fest vs. benutzerdefiniert) und können nicht gemeinsam in einem Kalender angezeigt werden. Bitte kombinieren Sie nur Buchungsoptionen mit demselben Slot-Typ.';
$string['shortcode:userid'] = 'Zeigt die ID der/des aktuellen Nutzer:in.';
$string['shortcodenotsupportedonyourdb'] = "Dieser Shortcode funktioniert nur auf Postgres & Mariadb Datenbanken.";
$string['shortcodesettings'] = "Shortcodes Einstellungen";
$string['shortcodesettings_desc'] = "Booking unterstützt einige Shortcodes, die es Ihnen ermöglichen, Buchungsoptionen an verschiedenen Stellen auf Ihrer Website anzuzeigen.";
$string['shortcodesispasswordprotected'] = "Shortcodes sind durch Passwörter geschützt";
$string['shortcodesoff'] = 'Shortcodes deaktivieren';
$string['shortcodesoff_desc'] = 'Aktivieren Sie diese Einstellung, wenn Sie Shortcodes (z.B. [courselist]) für die gesamte Website deaktivieren möchten.';
$string['shortcodesoffwarning'] = 'Shortcode [{$a}] kann nicht verwendet werden, da Shortcodes ausgeschalten sind.';
$string['shortcodespassword'] = "Passwort";
$string['shortcodespassword_desc'] = "Wenn Sie hier einen Wert eingeben, können Shortcodes nur mit dem Parameter 'password' verwendet werden, ansonsten kommt eine Warnung.
Beispiel: [courselist cmid=1 <b>password=top_secret123</b>] oder [courselist cmid=2 <b>password=\"Passwort mit Leerzeichen\"</b>]. Das Passwort darf die Zeichen &quot; ' \\ &amp; &lt; &gt; nicht enthalten.";
$string['shortcodespasswordinvalid'] = 'Das Passwort darf die Zeichen " \' \\ & < > nicht enthalten und nicht mit einem Leerzeichen beginnen oder enden: Ein Shortcode könnte so ein Passwort nie erfüllen.';
$string['shortcodeswithoutpasswordwarning'] = 'Sie verwenden den Shortcode &#91;{$a->shortcode}&#93; hier aktuell ohne Passwort. Das wird aus Sicherheitsgründen in zukünftigen Booking-Versionen nicht mehr möglich sein. Bitte <a href="{$a->url}">legen Sie ein Shortcode-Passwort fest</a> und verwenden Sie dieses bei allen Shortcodes, z.B. &#91;{$a->shortcode} password="me1n$passw0rt"&#93;. Diese Warnung sehen nur Administrator:innen.';
$string['shortcodeswrongpasswordwarning'] = 'Sie verwenden den Shortcode &#91;{$a->shortcode}&#93; hier aktuell ohne das Shortcode-Passwort. Das wird aus Sicherheitsgründen in zukünftigen Booking-Versionen nicht mehr möglich sein. Bitte verwenden Sie das <a href="{$a->url}">Shortcode-Passwort</a> bei allen Shortcodes, z.B. &#91;{$a->shortcode} password="me1n$passw0rt"&#93;. Diese Warnung sehen nur Administrator:innen.';
$string['shorttext'] = "Kurztext";
$string['showallbookingoptions'] = 'Alle Buchungsoptionen';
$string['showallteachers'] = '&gt;&gt; Alle Trainer:innen anzeigen';
$string['showboactions'] = "Aktiviere Aktionen nach der Buchung";
$string['showbookingdetailstoall'] = 'Buchungsdetails für alle anzeigen';
$string['showbookingdetailstoall_desc'] = 'Auch Gäste und ausgeloggte Nutzer:innen können Buchungsdetails sehen.';
$string['showcertificates'] = 'Zertifikate anzeigen';
$string['showchecklistdownloadbutton'] = 'Checklisten-Download-Button anzeigen';
$string['showchecklistdownloadbutton_desc'] = 'Wenn aktiviert, sehen Benutzer mit der Berechtigung "Checkliste herunterladen" einen Kontrollkästchen-Button zum Herunterladen einer Checkliste in der Buchungsoptionsbeschreibung.';
$string['showcoursenameandbutton'] = 'Kursnamen, Kurzinfo und einen Button, der die verfügbaren Buchungsoptionen öffnet, anzeigen';
$string['showcoursesofteacher'] = 'Kurse';
$string['showcustomfields'] = 'Anzuzeigende benutzerdefnierte Buchungsoptionsfelder';
$string['showcustomfields_desc'] = 'Wählen Sie die benutzerdefinierte Buchungsoptionfelder, die auf der Unterschriftenliste abgedruckt werden sollen';
$string['showdates'] = 'Zeige Termine';
$string['showdescription'] = 'Beschreibung anzeigen';
$string['showdescriptionnormally'] = 'Beschreibung normal anzeigen';
$string['showdetaildotsnextbookedalert'] = 'Bei gebuchten Optionen Link zu Details anzeigen';
$string['showdetaildotsnextbookedalert_desc'] = 'Wenn diese Option aktiviert ist, wird für Nutzende neben der Info dass eine Buchungsoption gebucht ist noch ein kleiner Button mit drei Punkten angezeigt,
der mit Detailansicht jener Option verlinkt ist.';
$string['showinapi'] = 'In API anzeigen?';
$string['showlistoncoursepage'] = 'Extra-Info auf Kursseite anzeigen';
$string['showlistoncoursepage_help'] = 'Wenn Sie diese Einstellung aktivieren, werden der Kursname, eine Kurzinfo
 und ein Button, der auf die verfügbaren Buchungsoptionen verlinkt, angezeigt.';
$string['showmessages'] = 'Zeige Nachrichten';
$string['showmybookingsonly'] = 'Meine Buchungen';
$string['showmyfavoritesonly'] = 'Meine Favoriten';
$string['showmyfieldofstudyonly'] = "Mein Studiengang";
$string['shownotificationlistplaces'] = 'Anzahl der Plätze auf der Benachrichtigungsliste anzeigen';
$string['shownotificationlistplaces_desc'] = 'Wenn aktiviert, wird die Anzahl der Plätze auf der Benachrichtigungsliste mit einem Glocken-Icon in der Spalte mit den verfügbaren Plätzen angezeigt (z.B. "20 / 20 (Glocken-Icon 4)"). Kann für einen einzelnen Shortcode mit dem Argument <b>shownotificationlist=1</b> bzw. <b>shownotificationlist=0</b> überschrieben werden. Die Anzahl sehen nur Personen mit dem Recht <b>mod/booking:viewnotificationlistplaces</b>.';
$string['showoptiondatesextrainfo'] = 'Extra-Infos zu Terminen anzeigen';
$string['showoptiondatesextrainfo_desc'] = 'Kommentare und Extra-Infos zu Terminen in der Liste der Buchungsoptionen anzeigen
(auf der Buchungsoptionsdetailseite werden die zusätzlichen Informationen immer angezeigt, unabhängig von dieser Einstellung).
<i>Hinweis: Links zu Online-Räumen (Zoom, Teams...) werden nur auf der Detailseite angezeigt, nicht in der Liste.</i>';
$string['showpriceifnotloggedin'] = 'Preis(e) anzeigen, wenn Nutzer:innen nicht eingeloggt sind';
$string['showprogressbars'] = 'Fortschrittsbalken für bereits vergangene Zeit anzeigen';
$string['showrecentupdates'] = 'Zeige die letzten Bearbeitungen';
$string['showsimilaroptions'] = 'Ähnliche Optionen anzeigen';
$string['showsubbookings'] = 'Zusatzbuchungen aktivieren';
$string['showteachersmailinglist'] = 'E-Mail-Liste für alle Trainer:innen anzeigen...';
$string['showviews'] = 'Ansichten der Buchungsoptionsübersicht';
$string['signature'] = 'Unterschrift';
$string['signinadddatemanually'] = 'Datum händisch eintragen';
$string['signinaddemptyrows'] = 'Leeren Zeilen hinzufügen';
$string['signincustfields'] = 'Anzuzeigende Profilfelder';
$string['signincustfields_desc'] = 'Wählen Sie die Profilfelder, die auf der Unterschriftenliste abgedruckt werden sollen';
$string['signinextracols'] = 'Extra Spalte auf der Unterschriftenliste';
$string['signinextracols_desc'] = 'Sie können bis zu 3 extra Spalten auf der Unterschriftenliste abbilden. Geben Sie den Titel der Spalte ein, oder lassen Sie das Feld leer, um keine extra Spalte anzuzeigen';
$string['signinextracolsheading'] = 'Zusätzliche Spalten auf der Unterschriftenliste';
$string['signinextrasessioncols'] = 'Extra-Spalten für Termine hinzufügen';
$string['signinformat'] = 'Speicherformat wählen';
$string['signinformatbutton'] = 'Aus HTML-Vorlage erstellen';
$string['signinhidedate'] = 'Termine ausblenden';
$string['signinlogo'] = 'Logo für die Unterschriftenliste';
$string['signinlogofooter'] = 'Logo in der Fußzeile auf der Unterschriftenliste';
$string['signinlogoheader'] = 'Logo in der Kopfzeile auf der Unterschriftenliste';
$string['signinonesession'] = 'Termin(e) im Header anzeigen';
$string['signinsheet_htmltemplate'] = 'HTML-Vorlage';
$string['signinsheet_legacy'] = 'Klassische Unterschriftenliste';
$string['signinsheetaddress'] = 'Adresse: ';
$string['signinsheetcolumndatetime'] = '{$a->day}. {$a->monthabbr}, {$a->time}';
$string['signinsheetconfigure'] = 'Unterschriftenliste konfigurieren';
$string['signinsheetconfigureinfo'] = 'Sobald Sie die Unterschriftenliste einmal konfiguriert und heruntergeladen haben, können Sie einfach den Button "{$a->downloadbutton}" verwenden (dieser behält die Einstellungen des letzten Downloads bei).<br><br>Solange für eine Buchungsoption noch keine Einstellungen gespeichert sind, gelten die Einstellungen der Buchungsinstanz (Abschnitt "{$a->instancesection}") bzw. – wenn die Instanz die Plugin-Konfiguration verwendet – die globalen Voreinstellungen (Abschnitt "{$a->presetssection}").<br><br>Aktuell verwendeter Modus: <b>{$a->mode}</b>';
$string['signinsheetconfigureinfoadmin'] = '(Als Admin können Sie den Modus in den <a href="{$a}" target="_blank">Plugin-Einstellungen</a> ändern.)';
$string['signinsheetdate'] = 'Termin(e): ';
$string['signinsheetdatetofillin'] = 'Datum: ';
$string['signinsheetdefaults'] = 'Voreinstellungen für den Download der Unterschriftenliste';
$string['signinsheetdefaults_desc'] = 'Diese Einstellungen werden für den Download der Unterschriftenliste verwendet, sofern sie nicht in einer Buchungsinstanz überschrieben oder in einer Buchungsoption gespeichert wurden.';
$string['signinsheetdownload'] = 'Unterschriftenliste herunterladen';
$string['signinsheetfields'] = 'Auf der Unterschriftenliste (PDF-Download)';
$string['signinsheethtml'] = 'HTML-Vorlage zur Erstellung von Unterschriftenlisten';
$string['signinsheethtmlallplaceholders'] = 'In der Vorlage für Unterschriftenlisten unterstützte Platzhalter der Buchungsregeln (als [[...]] zu schreiben)';
$string['signinsheethtmldescription'] = 'Sie können die folgenden Platzhalter verwenden (Groß-/Kleinschreibung spielt keine Rolle: [[FULLNAME]] funktioniert wie [[fullname]]):<br>
<br>
<b>Innerhalb von [[users]] ... [[/users]]:</b><br>
[[fullname]], [[firstname]], [[lastname]], [[email]], [[signature]], [[institution]], [[description]], [[city]], [[country]], [[idnumber]], [[phone1]], [[department]], [[address]], [[places]], [[userpic]] sowie benutzerdefinierte Profilfelder über ihren Kurznamen, z.B. [[meinkurzname]]<br>
<br>
<b>Außerhalb von [[users]]:</b><br>
[[location]], [[dayofweektime]], [[teachers]], [[dates]], [[logourl]], [[footerlogourl]], [[tablename]]<br>
Zusätzlich können außerhalb von [[users]] die unten aufgelisteten Platzhalter der Buchungsregeln verwendet werden - mit doppelten eckigen Klammern statt geschweifter Klammern geschrieben, z.B. [[bookingoptionname]], [[startdate]], [[numberparticipants]] oder benutzerdefinierte Felder der Buchungsoption über ihren Kurznamen ([[meinkurzname]]). Benutzerdefinierte Profilfelder und andere personenbezogene Platzhalter (z.B. [[firstname]]) stehen nur innerhalb von [[users]] zur Verfügung.<br>
<br>
Verwenden Sie nur einfaches HTML, das von TCPDF / PhpWord unterstützt wird. Um Unterschriften in eine Tabelle einzufügen, verwenden Sie die CSS-Klasse <code>"signaturetable"</code>.';
$string['signinsheethtmlfooter'] = 'HTML-Vorlage für die Fußzeile der Unterschriftenliste';
$string['signinsheethtmlfooterdescription'] = 'Wird am unteren Rand jeder Seite der aus der HTML-Vorlage erstellten Unterschriftenliste ausgegeben. Leer lassen für keine Fußzeile. Alle außerhalb von [[users]] verfügbaren Platzhalter können verwendet werden, zusätzlich [[page]] (Nummer der aktuellen Seite), [[pages]] (Anzahl der Seiten) und [[footerlogourl]] (das Logo in der Fußzeile, siehe unten). In Word-Dokumenten wird die Fußzeile als reiner Text eingefügt: Tags und Bilder entfallen, jede Zeile des HTML wird eine Zeile der Fußzeile.';
$string['signinsheetlegacyremovalacknowledged'] = 'Ich verstehe, dass der klassische Modus für Unterschriftenlisten in einer künftigen Version von Booking entfernt wird, und dass ich bis dahin eine HTML-Vorlage einrichten und auf den HTML-Modus umstellen muss.';
$string['signinsheetlegacyremovalacknowledged_desc'] = 'Sie verwenden noch den veralteten klassischen Modus für Unterschriftenlisten. Bitte bestätigen Sie, dass Sie sich der bevorstehenden Entfernung bewusst sind und rechtzeitig auf die HTML-Vorlage umstellen werden. Die Warnung zum klassischen Modus wird angezeigt, bis Sie bestätigen.';
$string['signinsheetlegacywarning'] = 'Diese Website verwendet noch den Modus "{$a->legacy}" für Unterschriftenlisten. Dieser Modus ist veraltet und wird in einer künftigen Version von Booking entfernt. Bitte richten Sie bis dahin eine HTML-Vorlage ein und stellen Sie in den <a href="{$a->url}">Plugin-Einstellungen</a> (Einstellung "{$a->modesetting}") auf den Modus "{$a->htmltemplate}" um. Um diese Warnung auszublenden, aktivieren Sie die Checkbox "{$a->acknowledge}" unter dieser Einstellung.';
$string['signinsheetlocation'] = 'Ort: ';
$string['signinsheetmode'] = 'Anwesenheitsliste Modus';
$string['signinsheetmode_desc'] = 'Wählen Sie den Modus für das Herunterladen der Anwesenheitsliste: HTML-Vorlage oder Legacy-Modus.';
$string['signinsheettoporientation'] = 'Ausrichtung oberer Button-Unterschriftenliste';
$string['signinsheettoporientationdesc'] = 'Orientierung PDF download oberer Button';
$string['signinsheettoporientationdesc_help'] = 'Legt die Standardausrichtung für den oberen Download-Button der Unterschriftenliste fest. Wählen Sie zwischen Hochformat und Querformat.';
$string['signinsheetusepluginconfig'] = 'Einstellungen für die Unterschriftenliste aus der <a href="{$a}" target="_blank">Plugin-Konfiguration</a> verwenden';
$string['simplecertificateoption'] = 'Einfache Zertifikatsoption';
$string['skipableconditions'] = 'Bestimmte Verfügbarkeitsbedingungen ausschalten';
$string['skipableconditions_desc'] = 'Wählen Sie aus, welche Verfügbarkeitsbedingungen während des Buchungsprozesses übersprungen werden sollen.';
$string['skipbookingrulesmode'] = 'Anwendung der Buchungsregeln';
$string['skipbookingrulesoptin'] = 'Opt in: Nur folgende Regeln anwenden';
$string['skipbookingrulesoptout'] = 'Opt out: Folgende Regeln nicht anwenden';
$string['skipbookingrulesrules'] = 'Auswahl der Buchungsregeln';
$string['skipsetbackoptionstable'] = 'Deaktiviere "setbackoptionstable"-Cache-Bereinigung (nur für sehr leistungsstarke Umgebungen)';
$string['skipsetbackoptionstable_desc'] = 'Wenn aktiviert, löst die Aufgabe zum Bereinigen von Kampagnen-Caches NICHT das Ereignis "setbackoptionstable" aus. Dies kann die Leistung verbessern, aber zu veralteten Caches führen; nur auf sehr leistungsstarken Sites mit alternativer Cache-Invaliderung aktivieren.';
$string['slot_add_examiners_to_slots'] = 'Pruefer:innen zu Slots hinzufuegen';
$string['slot_allow_self_rebooking'] = 'Umbuchen erlauben';
$string['slot_allow_self_rebooking_help'] = 'Wenn aktiviert, können Teilnehmer:innen ihre eigenen gebuchten Slots ändern:

* Einen Slot auf eine andere freie Zeit verschieben (Button „Slot verschieben oder stornieren“).
* Einen einzelnen Slot stornieren (Papierkorb-Button neben jedem gebuchten Slot). Dafür muss in der Buchungsinstanz auch „Teilnehmer:innen dürfen Buchungen selbst stornieren“ aktiviert sein.

Ohne diese Einstellung können Teilnehmer:innen nur ihre ganze Buchung stornieren.

Nur Slots vor der „Frist zum Umbuchen/Stornieren“ können geändert werden. Wird auf einen teureren Slot verschoben, kommt die Differenz in den Warenkorb. Bei einem günstigeren Slot wird die Differenz als Guthaben erstattet.';
$string['slot_allow_self_rebooking_hint'] = 'Teilnehmer:innen können ihre ganze Buchung stornieren, aber keine einzelnen Slots stornieren oder verschieben. Aktivieren Sie dafür „Umbuchen erlauben“.';
$string['slot_book_button'] = 'Buchen';
$string['slot_bookbar_choose'] = 'Tag, Beginn und Dauer wählen';
$string['slot_bookbar_choose_startend'] = 'Tag, Start und Ende wählen';
$string['slot_bookbar_extends'] = 'Schließt an deine Buchung an: Sie wird verlängert, es entsteht keine zweite Buchung.';
$string['slot_bookbar_overlaps_own'] = 'Überschneidet sich mit deiner Buchung. Tippe auf deine Buchung, um sie zu ändern oder zu verlängern.';
$string['slot_booked_event_description'] = 'Benutzer:in mit ID {$a->adminid} hat die Slot-Buchungsantwort {$a->baid} (Option {$a->optionid}) für Benutzer:in {$a->userid} mit {$a->slotcount} Slot(s) erstellt.';
$string['slot_booked_event_name'] = 'Buchungsslot gebucht';
$string['slot_booked_examiners'] = 'Prüfer:innen';
$string['slot_booking_day_not_bookable'] = 'An diesem Tag kann nicht gebucht werden.';
$string['slot_booking_duration'] = 'Dauer';
$string['slot_booking_end'] = 'Ende';
$string['slot_booking_end_adjusted'] = 'Ende auf {$a} gesetzt, passend zu den buchbaren Dauern.';
$string['slot_booking_end_date'] = 'Enddatum';
$string['slot_booking_end_time'] = 'Endzeit';
$string['slot_booking_notice_0'] = 'Kein Mindestvorlauf';
$string['slot_booking_notice_120'] = 'Mindestens 2 Stunden vor Slot-Start';
$string['slot_booking_notice_1440'] = 'Mindestens 24 Stunden vor Slot-Start';
$string['slot_booking_notice_2880'] = 'Mindestens 48 Stunden vor Slot-Start';
$string['slot_booking_notice_30'] = 'Mindestens 30 Minuten vor Slot-Start';
$string['slot_booking_notice_60'] = 'Mindestens 1 Stunde vor Slot-Start';
$string['slot_booking_notice_720'] = 'Mindestens 12 Stunden vor Slot-Start';
$string['slot_booking_notice_minutes'] = 'Mindestvorlauf für Buchungen (relativ zum Slot-Start)';
$string['slot_booking_notice_minutes_desc'] = 'Websiteweiter Standard in Minuten: wie lange vor seinem Start ein Slot spätestens gebucht werden muss. Slots, die früher beginnen, werden nicht angeboten und können nicht gebucht werden. 0 = kein Mindestvorlauf. Buchungsinstanzen und Optionen können dies überschreiben.';
$string['slot_booking_notice_minutes_help'] = 'Wie lange vor seinem Start ein Slot spätestens gebucht werden muss. Slots, die früher beginnen, werden nicht angeboten und können nicht gebucht werden. Jeder Slot wird einzeln geprüft. Das gilt auch für den neuen Slot beim Umbuchen. Es gilt nicht, wenn jemand für eine andere Person bucht, z. B. an der Kassa. „Standard verwenden" erbt den Wert der Buchungsinstanz bzw. der Website.';
$string['slot_booking_start'] = 'Start';
$string['slot_booking_start_adjusted'] = 'Start auf {$a} gesetzt.';
$string['slot_booking_start_choose'] = 'Bitte wählen...';
$string['slot_booking_start_date'] = 'Startdatum';
$string['slot_booking_start_hint'] = 'Klicken oder tippen Sie in die Zeitleiste oder wählen Sie eine Startzeit.';
$string['slot_booking_start_time'] = 'Startzeit';
$string['slot_booking_view_calendar'] = 'Kalenderansicht';
$string['slot_booking_view_list'] = 'Listenansicht';
$string['slot_booking_view_mode'] = 'Slot-Buchungsansicht';
$string['slot_bookings_display_mode'] = 'Anzeige der Slot-Buchungsanzahl in der Optionsliste';
$string['slot_bookings_display_mode_availableforuser'] = 'Anzahl der noch verfügbaren Slots anzeigen';
$string['slot_bookings_display_mode_bookedvscapacity'] = 'Gebucht / verfügbare Plätze anzeigen (Legacy)';
$string['slot_bookings_display_mode_desc'] = 'Wählen Sie, wie Slot-Buchungszahlen in der Tabelle der Buchungsoptionen angezeigt werden.';
$string['slot_buffer_combination_mode'] = 'Umgang mit angrenzenden Pufferzeiten';
$string['slot_buffer_combination_mode_help'] = 'Wenn die Nachbereitungszeit eines Slots auf die Vorbereitungszeit des nächsten trifft: "Puffer dürfen sich überschneiden" verlangt nur den Abstand des längeren der beiden Puffer; "Puffer werden summiert" verlangt die volle Länge beider Puffer nacheinander.';
$string['slot_buffer_combination_mode_overlap'] = 'Puffer dürfen sich überschneiden';
$string['slot_buffer_combination_mode_summed'] = 'Puffer werden summiert';
$string['slot_buffer_cooldown_minutes'] = 'Nachbereitungszeit nach Slot (Minuten)';
$string['slot_buffer_cooldown_minutes_help'] = 'Sperrt diese Anzahl an Minuten nach dem Ende eines Slots, z.B. für Reinigung oder Nachbereitung. 0 deaktiviert die Nachbereitungszeit.';
$string['slot_buffer_warmup_minutes'] = 'Vorbereitungszeit vor Slot (Minuten)';
$string['slot_buffer_warmup_minutes_help'] = 'Sperrt diese Anzahl an Minuten vor dem Start eines Slots, z.B. für Vorbereitung. 0 deaktiviert die Vorbereitungszeit.';
$string['slot_calendar_day'] = 'Tag';
$string['slot_calendar_day_bookable'] = 'Buchbar';
$string['slot_calendar_event_title'] = 'Auslastung: {$a}';
$string['slot_calendar_month'] = 'Monat';
$string['slot_calendar_no_booked_slots'] = 'An diesem Tag sind keine Slots gebucht.';
$string['slot_calendar_occupancy'] = 'Auslastung';
$string['slot_calendar_ownbooking'] = 'Ihre Buchung';
$string['slot_calendar_price_legend'] = 'Preis-Legende:';
$string['slot_calendar_select_slot'] = 'Wählen Sie einen Slot aus, um die gebuchten Teilnehmenden zu sehen.';
$string['slot_calendar_selected_count'] = '{$a->selected}/{$a->max} ausgewählt';
$string['slot_calendar_slot_count'] = '{$a} Slots';
$string['slot_calendar_slots_header'] = 'Slots';
$string['slot_calendar_students'] = 'Gebuchte Teilnehmende';
$string['slot_calendar_teachers'] = 'Gebuchte Pruefer:innen';
$string['slot_calendar_title'] = 'Slot-Kalender';
$string['slot_calendar_week'] = 'Woche';
$string['slot_calendar_week_of'] = 'Woche vom {$a}';
$string['slot_cancel_heading'] = 'Einzelne Slots stornieren';
$string['slot_cancel_select'] = 'Wähle die gebuchten Slots, die du stornieren möchtest. Slots, deren Frist abgelaufen ist, können nicht storniert werden.';
$string['slot_cancel_submit'] = 'Ausgewählte Slots stornieren';
$string['slot_cancelled_event_description'] = 'Benutzer:in mit ID {$a->adminid} hat die Slot-Buchungsantwort {$a->baid} (Option {$a->optionid}) für Benutzer:in {$a->userid} mit {$a->slotcount} Slot(s) storniert.';
$string['slot_cancelled_event_name'] = 'Buchungsslot storniert';
$string['slot_cart_numslots'] = 'Anzahl der Slots: {$a}';
$string['slot_change_deadline_0'] = 'Bis Slot-Start';
$string['slot_change_deadline_120'] = 'Bis 2 Stunden vor Slot-Start';
$string['slot_change_deadline_1440'] = 'Bis 24 Stunden vor Slot-Start';
$string['slot_change_deadline_30'] = 'Bis 30 Minuten vor Slot-Start';
$string['slot_change_deadline_60'] = 'Bis 1 Stunde vor Slot-Start';
$string['slot_change_deadline_720'] = 'Bis 12 Stunden vor Slot-Start';
$string['slot_change_deadline_inherit'] = 'Standard verwenden';
$string['slot_change_deadline_m30'] = 'Bis 30 Minuten nach Slot-Start';
$string['slot_change_deadline_m60'] = 'Bis 1 Stunde nach Slot-Start';
$string['slot_change_deadline_minutes'] = 'Frist zum Umbuchen/Stornieren (relativ zum Slot-Start)';
$string['slot_change_deadline_minutes_desc'] = 'Websiteweiter Standard in Minuten für die Umbuch-/Storno-Frist, relativ zum Start jedes Slots (positiv = vor Start, 0 = bis Start, negativ = nach Start). Buchungsinstanzen und Optionen können dies überschreiben.';
$string['slot_change_deadline_minutes_help'] = 'Bis wann Teilnehmer:innen einen gebuchten Slot umbuchen oder stornieren dürfen, relativ zum Start des jeweiligen Slots. Jeder Slot wird einzeln geprüft. „Standard verwenden" erbt den Wert der Buchungsinstanz bzw. der Website.

Wenn alle gebuchten Slots einer Person diese Frist überschritten haben, sieht sie keinen Button „Slot verschieben oder stornieren“ und keine Papierkorb-Buttons.';
$string['slot_closing_time'] = 'Schließzeit (HH:MM)';
$string['slot_compactcalendar_allday'] = 'Ganztägig';
$string['slot_compactcalendar_day'] = 'Tag';
$string['slot_compactcalendar_more'] = 'weitere';
$string['slot_compactcalendar_showmonth'] = 'Monat anzeigen';
$string['slot_compactcalendar_showweek'] = 'Woche anzeigen';
$string['slot_custom_duration'] = 'Dauer';
$string['slot_custom_duration_step_minutes'] = 'Schrittweite der Slot-Dauer (Minuten)';
$string['slot_custom_duration_step_minutes_help'] = 'Granularität der wählbaren Slot-Länge zwischen minimaler und maximaler Slot-Dauer. Beispiel: Bei einem Minimum von 15 Minuten, einem Maximum von 30 Minuten und einer Schrittweite von 5 Minuten können Nutzer:innen eine Dauer von 15, 20, 25 oder 30 Minuten wählen.';
$string['slot_custom_max_days'] = 'Maximale Tage pro Slot';
$string['slot_custom_max_duration'] = 'Maximale Slot-Dauer';
$string['slot_custom_min_duration'] = 'Minimale Slot-Dauer';
$string['slot_custom_start'] = 'Start';
$string['slot_custom_start_interval_minutes'] = 'Intervall fuer Slot-Start (Minuten)';
$string['slot_custom_time_input'] = 'Zeiteingabe bei frei wählbaren Slots';
$string['slot_custom_time_input_desc'] = 'Wie die Zeit eines frei wählbaren Slots gewählt wird: Dauer und Start aus Listen, oder Start und Ende mit Datums- und Uhrzeitfeldern, die auf Smartphones und Tablets deren eigene Auswahl öffnen. Ändert sich der Start, wird das Ende auf Start plus kürzeste buchbare Dauer gesetzt.';
$string['slot_custom_time_input_durationstart'] = 'Dauer und Start';
$string['slot_custom_time_input_startend'] = 'Start und Ende (Datum und Uhrzeit)';
$string['slot_day_fri'] = 'Freitag';
$string['slot_day_mon'] = 'Montag';
$string['slot_day_sat'] = 'Samstag';
$string['slot_day_slotcount'] = '{$a} Slots';
$string['slot_day_sun'] = 'Sonntag';
$string['slot_day_thu'] = 'Donnerstag';
$string['slot_day_tue'] = 'Dienstag';
$string['slot_day_wed'] = 'Mittwoch';
$string['slot_duration_minutes'] = 'Slot-Dauer (Minuten)';
$string['slot_enable'] = 'Slot-Buchung aktivieren';
$string['slot_error_book_again_not_allowed'] = 'Sie haben für diese Buchungsoption bereits eine Buchung und eine erneute Buchung ist derzeit nicht erlaubt.';
$string['slot_error_booking_notice'] = 'Dieser Slot beginnt zu bald. Slots müssen mindestens {$a} vor ihrem Start gebucht werden.';
$string['slot_error_buffer_conflict'] = 'Dieser Slot ist nicht verfügbar, weil er in die Vor- oder Nachbereitungszeit einer anderen Buchung fällt.';
$string['slot_error_duration_positive'] = 'Die Dauer muss mindestens 1 betragen.';
$string['slot_error_editownonly'] = 'Sie können nur Ihre eigenen Abwesenheitsblöcke bearbeiten.';
$string['slot_error_entity_occupied'] = 'Dieser Slot ist nicht verfügbar, weil der Ort zu dieser Zeit bereits belegt ist.';
$string['slot_error_max_slots_reached'] = 'Sie haben die maximale Anzahl an Slots, die Sie für diese Buchungsoption buchen können, bereits erreicht.';
$string['slot_error_nonnegative'] = 'Der Wert muss 0 oder größer sein.';
$string['slot_error_positive'] = 'Der Wert muss größer als 0 sein.';
$string['slot_error_selected_unavailable'] = 'Der gewählte Slot ist nicht mehr verfügbar. Bitte wählen Sie einen anderen Slot.';
$string['slot_error_selection_overlap'] = 'Die gewählten Slots überschneiden sich zeitlich. Bitte wählen Sie nicht überlappende Slots.';
$string['slot_error_selection_required'] = 'Bitte wählen Sie einen gültigen Slot aus.';
$string['slot_error_selection_toomany'] = 'Bitte wählen Sie höchstens {$a} Slot(s) aus.';
$string['slot_error_start_required'] = 'Bitte wählen Sie eine Startzeit.';
$string['slot_error_teacher_required'] = 'Bitte wählen Sie eine Prüfer:in aus.';
$string['slot_error_timeformat'] = 'Bitte verwenden Sie das Format HH:MM (24:00 ist als Tagesende erlaubt).';
$string['slot_error_validrange'] = 'Gültig bis muss nach Gültig von liegen.';
$string['slot_examiners_per_slot'] = 'Pruefer:innen pro Slot';
$string['slot_extend_button'] = 'Verlängern';
$string['slot_extend_button_until'] = 'Verlängern bis {$a}';
$string['slot_extend_current'] = 'Deine Buchung: {$a}';
$string['slot_extend_done'] = 'Verlängert: Ende jetzt {$a}.';
$string['slot_extend_duration'] = 'Dauer neu';
$string['slot_extend_free_until'] = 'Frei bis {$a}, danach ist bereits gebucht.';
$string['slot_extend_newend'] = 'Ende neu';
$string['slot_extend_none'] = 'Direkt nach deiner Buchung ist bereits gebucht oder geschlossen. Verlängern ist nicht möglich.';
$string['slot_extend_oldend'] = 'Ende bisher';
$string['slot_extend_plus_day'] = '+1 Tag';
$string['slot_extend_plus_days'] = '+{$a} Tage';
$string['slot_extend_plus_hours'] = '+{$a} h';
$string['slot_extend_plus_minutes'] = '+{$a} min';
$string['slot_extend_quick'] = 'Verlängern um';
$string['slot_extend_taken_from'] = 'ab {$a} gebucht';
$string['slot_extend_title'] = 'Buchung verlängern';
$string['slot_interval_minutes'] = 'Slot-Intervall (Minuten)';
$string['slot_justbooked_notification'] = 'Dein Slot wurde erfolgreich gebucht.';
$string['slot_legend_available'] = 'Verfügbar';
$string['slot_legend_blocked'] = 'Nicht buchbar';
$string['slot_legend_mine'] = 'Ihre Buchung';
$string['slot_max_participants_per_slot'] = 'Max. Teilnehmer:innen pro Slot';
$string['slot_max_slots_per_user'] = 'Max. Slots pro Nutzer:in';
$string['slot_max_slots_per_user_help'] = 'Die maximale Anzahl an Slots, die eine Person in EINER einzelnen Buchung buchen kann. Sobald "Wiederbuchung erlauben" eine neue Buchung zulässt, beginnt dieses Kontingent wieder bei null: Die Slots der früheren Buchung bleiben gebucht und ihre Zeiträume weiterhin reserviert, zählen aber nicht mehr auf dieses Limit. Ist "Wiederbuchung erlauben" deaktiviert, ist gar keine zweite Buchung möglich, womit dieser Wert der Gesamtzahl an Slots entspricht, die eine Person halten kann.';
$string['slot_move_action'] = 'Slot verschieben';
$string['slot_move_booked_label'] = 'Gebucht';
$string['slot_move_current_booking'] = 'Aktuell gebucht';
$string['slot_move_event_description_multi'] = 'Benutzer:in mit ID {$a->adminid} hat die Buchungsantwort {$a->baid} (Option {$a->optionid}) für Benutzer:in {$a->userid} verschoben. Verschobene Slots von {$a->oldslots} auf {$a->newslots}. Grund: {$a->reason}';
$string['slot_move_event_description_single'] = 'Benutzer:in mit ID {$a->adminid} hat die Buchungsantwort {$a->baid} (Option {$a->optionid}) für Benutzer:in {$a->userid} verschoben. Verschobener Slot von {$a->oldslots} auf {$a->newslots}. Grund: {$a->reason}';
$string['slot_move_event_name'] = 'Buchungsslot verschoben';
$string['slot_move_locked_label'] = 'Gesperrt (Frist abgelaufen)';
$string['slot_move_notpending'] = 'Diese Umbuchung ist nicht mehr offen und kann nicht abgeschlossen werden.';
$string['slot_move_or_cancel_action'] = 'Slot verschieben oder stornieren';
$string['slot_move_reason'] = 'Grund der Verschiebung';
$string['slot_move_select'] = 'Neuen Slot auswählen';
$string['slot_move_success'] = 'Slot wurde erfolgreich verschoben.';
$string['slot_no_open_slots'] = 'Derzeit sind keine verfügbaren Slots vorhanden.';
$string['slot_nosubscribe'] = 'Da für diese Option die Slot-Buchung aktiviert ist, können hier keine Nutzer:innen gebucht werden.';
$string['slot_nosubscribe_cashier'] = 'Buchungen können über die Kassa vorgenommen werden.';
$string['slot_nosubscribe_unenrol'] = 'Nutzer:innen können in der Liste auf der Buchungen-Seite von dieser Option abgemeldet werden.';
$string['slot_opening_time'] = 'Öffnungszeit (HH:MM)';
$string['slot_overview_heading'] = 'Slot-Verfügbarkeit';
$string['slot_own_changed'] = 'Diese Buchung wurde inzwischen geändert. Bitte prüfen Sie den Kalender erneut.';
$string['slot_own_confirmprice'] = 'Ich akzeptiere die daraus folgende Preisänderung.';
$string['slot_own_date'] = 'Datum';
$string['slot_own_delete'] = 'Buchung löschen';
$string['slot_own_delete_confirm_body'] = 'Möchten Sie Ihre Buchung {$a} wirklich löschen? Dies kann nicht rückgängig gemacht werden.';
$string['slot_own_edit_current'] = 'Aktuelle Buchung: {$a}';
$string['slot_own_edit_hint'] = 'Klicken, um Ihre Buchung zu bearbeiten oder zu löschen';
$string['slot_own_edit_price_confirm'] = 'Durch diese Änderung ändert sich der Preis um {$a}. Bitte bestätigen Sie die Preisänderung.';
$string['slot_own_edit_title'] = 'Buchung bearbeiten';
$string['slot_own_error_title'] = 'Diese Buchung kann nicht geändert werden';
$string['slot_own_extend_hint'] = 'Klicken, um deine Buchung zu verlängern';
$string['slot_picker_apply'] = 'Übernehmen';
$string['slot_picker_choosefree'] = 'Bitte eine freie Zeit wählen.';
$string['slot_picker_day'] = 'Tag';
$string['slot_picker_endfollows'] = 'Das Ende wird auf {$a} später gesetzt.';
$string['slot_picker_hour'] = 'Stunde';
$string['slot_picker_minute'] = 'Minute';
$string['slot_picker_plusday'] = '+1 Tag';
$string['slot_picker_plusdays'] = '+{$a} Tage';
$string['slot_picker_sameday'] = 'gleicher Tag';
$string['slot_price_base_info'] = 'Bei Slot-Buchungen ist der initiale Preis in diesem Abschnitt der Basispreis für alle Slots. Einzelne Slots können danach über den Slot-Regel-Editor eigene Preise erhalten.';
$string['slot_price_from'] = 'ab {$a}';
$string['slot_price_legend'] = 'Preis-Legende';
$string['slot_price_legend_free'] = 'Kostenlos';
$string['slot_price_source_info'] = 'Die Slot-Bepreisung verwendet den regulären Optionspreis aus dem Preis-Abschnitt.';
$string['slot_range_chooseend'] = 'letzten Tag wählen (bis {$a})';
$string['slot_range_clicksetsend'] = 'Klick setzt den letzten Tag';
$string['slot_range_day'] = '1 Tag';
$string['slot_range_days'] = '{$a} Tage';
$string['slot_range_from'] = 'Ab {$a}';
$string['slot_range_hint'] = 'Erster Klick: erster Tag, zweiter Klick: letzter Tag.';
$string['slot_rebook'] = 'Umbuchen';
$string['slot_rebook_action'] = 'Slot umbuchen';
$string['slot_rebook_deadline_passed'] = 'Die Frist zum Umbuchen ist abgelaufen.';
$string['slot_rebook_not_allowed'] = 'Sie dürfen diesen Slot nicht umbuchen.';
$string['slot_rebook_reason'] = 'Grund (optional)';
$string['slot_rebook_slot_started'] = 'Ein bereits begonnener Slot kann nicht abgegeben werden.';
$string['slot_rebook_success'] = 'Slot wurde erfolgreich umgebucht.';
$string['slot_release_action'] = 'Slot stornieren';
$string['slot_release_cart_refused'] = 'Diese Buchung kann nicht storniert werden: {$a}';
$string['slot_release_confirm_body'] = 'Willst du den Slot "{$a}" wirklich stornieren? Das kann nicht rückgängig gemacht werden.';
$string['slot_release_confirm_title'] = 'Slot stornieren';
$string['slot_release_error_title'] = 'Dieser Slot kann nicht storniert werden';
$string['slot_release_policy_blocked'] = 'Das Stornieren von Slots ist bei dieser Buchungsoption nicht möglich.';
$string['slot_report_numslots'] = 'Gebuchte Slots';
$string['slot_report_price'] = 'Bezahlter Slot-Preis';
$string['slot_report_teachers'] = 'Zugewiesene Pruefer:innen';
$string['slot_review_confirm'] = 'Verbindlich buchen';
$string['slot_review_duration'] = 'Dauer';
$string['slot_review_end'] = 'Ende';
$string['slot_review_location'] = 'Ort';
$string['slot_review_option'] = 'Buchungsoption';
$string['slot_review_price'] = 'Preis';
$string['slot_review_start'] = 'Beginn';
$string['slot_rule_active_range'] = 'Aktiver Zeitraum';
$string['slot_rule_activefrom'] = 'Aktiv ab';
$string['slot_rule_activeuntil'] = 'Aktiv bis';
$string['slot_rule_delete_confirm'] = 'Möchten Sie diese Slot-Regel wirklich löschen?';
$string['slot_rule_deleted'] = 'Slot-Regel gelöscht.';
$string['slot_rule_editor_formheader'] = 'Slot-Regel erstellen oder bearbeiten';
$string['slot_rule_editor_label'] = 'Slot-Regeln';
$string['slot_rule_editor_open'] = 'Slot-Regel-Editor öffnen';
$string['slot_rule_editor_savefirst'] = 'Speichern Sie diese Buchungsoption zuerst, um Slot-Regeln zu verwalten.';
$string['slot_rule_editor_title'] = 'Slot-Regel-Editor';
$string['slot_rule_error_activerange'] = 'Das "Aktiv bis"-Datum muss nach dem "Aktiv ab"-Datum liegen.';
$string['slot_rule_existing'] = 'Bestehende Slot-Regeln';
$string['slot_rule_none'] = 'Für diese Option existieren noch keine Slot-Regeln.';
$string['slot_rule_price_delete_confirm'] = 'Möchten Sie diesen Preiseintrag der Slot-Regel wirklich löschen?';
$string['slot_rule_price_deleted'] = 'Preiseintrag der Slot-Regel gelöscht.';
$string['slot_rule_price_summary'] = 'Preisauswirkung';
$string['slot_rule_pricecategoryidentifier'] = 'Identifier der Preiskategorie';
$string['slot_rule_pricecurrency'] = 'Währung (optional)';
$string['slot_rule_priceheader'] = 'Details der Preisregel';
$string['slot_rule_pricemode'] = 'Preismodus';
$string['slot_rule_pricemode_absolute'] = 'Absoluter Wert';
$string['slot_rule_pricemode_delta'] = 'Differenz (Delta)';
$string['slot_rule_pricemode_factor'] = 'Faktor';
$string['slot_rule_pricevalue'] = 'Preiswert';
$string['slot_rule_priority'] = 'Priorität';
$string['slot_rule_saved'] = 'Slot-Regel gespeichert.';
$string['slot_rule_tables_missing'] = 'Die Tabellen für Slot-Regeln sind noch nicht verfügbar. Bitte führen Sie zuerst das Plugin-Upgrade durch.';
$string['slot_rule_timerangeend'] = 'Endzeit (HH:MM)';
$string['slot_rule_timerangestart'] = 'Startzeit (HH:MM)';
$string['slot_rule_timewindow'] = 'Zeitfenster';
$string['slot_rule_type'] = 'Regeltyp';
$string['slot_rule_type_closed'] = 'Geschlossene Slots';
$string['slot_rule_type_price'] = 'Preisanpassung';
$string['slot_rule_useactiverange'] = 'Auf aktiven Datumsbereich beschränken';
$string['slot_rule_weekdays'] = 'Wochentage';
$string['slot_select_required'] = 'Bitte wählen Sie zuerst einen verfügbaren Slot aus.';
$string['slot_selection'] = 'Slot';
$string['slot_selection_count'] = '{$a->count} von {$a->max} ausgewählt';
$string['slot_selection_gotoday'] = 'Diesen Tag im Kalender anzeigen';
$string['slot_selection_limit_reached'] = 'Sie können höchstens {$a} Slot(s) auswählen. Wählen Sie zuerst einen Slot ab, um einen anderen zu wählen.';
$string['slot_selection_remove'] = 'Diesen Slot aus der Auswahl entfernen';
$string['slot_selection_selectedday'] = 'An diesem Tag ausgewählte Slots';
$string['slot_selection_summary_heading'] = 'Ausgewählte Slots';
$string['slot_selection_total'] = 'Gesamt';
$string['slot_session_dates_hint'] = 'Wenn Sie "Aus Optionsterminen (Sessions)" wählen, definieren Sie die eigentlichen Slot-Zeiten im Abschnitt Termine weiter unten.';
$string['slot_settings_header'] = 'Slot-Buchung Einstellungen';
$string['slot_student_teacher_assignments'] = 'Pruefer:innen-Zuweisung pro Teilnehmer:in';
$string['slot_student_teacher_assignments_desc'] = 'Weisen Sie jeder eingeschriebenen Person eine oder mehrere Pruefer:innen aus dem Pruefer:innen-Pool dieser Option zu.';
$string['slot_student_teacher_assignments_no_students'] = 'In diesem Kurs sind keine eingeschriebenen Teilnehmenden vorhanden.';
$string['slot_student_teacher_assignments_no_teachers'] = 'In dieser Option sind keine Pruefer:innen im Pruefer:innen-Pool konfiguriert.';
$string['slot_student_teacher_assignments_saved'] = 'Pruefer:innen-Zuweisungen wurden gespeichert.';
$string['slot_student_teacher_assignments_teachers'] = 'Zugewiesene Pruefer:innen';
$string['slot_tab_book'] = 'Weiteren Slot buchen';
$string['slot_tab_move'] = 'Slot umbuchen';
$string['slot_teacher_pool'] = 'Pruefer:innen-Pool';
$string['slot_teacher_unavailability'] = 'Pruefer:innen-Abwesenheit';
$string['slot_teacher_unavailability_for'] = 'Abwesenheiten für {$a}';
$string['slot_teachers_required'] = 'Benoetigte Pruefer:innen pro Slot';
$string['slot_type'] = 'Slot-Typ';
$string['slot_type_change_confirm'] = 'Ich verstehe die Auswirkungen und bestaetige den Wechsel des Optionstyps.';
$string['slot_type_change_warning'] = 'Diese Slot-Option hat bereits Buchungsantworten. Ein Wechsel des Optionstyps kann bestehende Slot-Buchungen ungueltig machen. Bitte bestaetigen Sie, um fortzufahren.';
$string['slot_type_fixed'] = 'Fix';
$string['slot_type_rolling'] = 'Rolling';
$string['slot_type_session'] = 'Aus Optionsterminen (Sessions)';
$string['slot_type_userdefined'] = 'Benutzerdefiniert';
$string['slot_unavailability_blocks'] = 'Abwesenheitsblöcke';
$string['slot_unavailability_helptext'] = 'Wählen Sie Slots aus, um sie im gewählten Modus zu markieren. Im Verfügbarkeitsmodus bleiben die ausgewählten Slots verfügbar und alle anderen Slots im Geltungsbereich werden nicht verfügbar.';
$string['slot_unavailability_mode'] = 'Markierungsmodus';
$string['slot_unavailability_mode_availability'] = 'Verfügbare Slots markieren (grün)';
$string['slot_unavailability_mode_unavailability'] = 'Nicht verfügbare Slots markieren (rot)';
$string['slot_unavailability_no_slots'] = 'Im gewählten Geltungsbereich wurden keine Slots gefunden.';
$string['slot_unavailability_scope'] = 'Geltungsbereich';
$string['slot_unavailability_scope_currentfallback'] = 'Aktuelle Slot-Option';
$string['slot_unavailability_scope_instance'] = 'Buchungsinstanz (alle Slot-Optionen)';
$string['slot_unavailability_scope_option'] = 'Bestimmte Slot-Option';
$string['slot_unavailability_scope_system'] = 'System (alle Buchungen mit dieser/diesem Prüfer:in)';
$string['slot_unavailability_scope_targetoption'] = 'Slot-Option im Geltungsbereich';
$string['slot_unavailability_viewmode'] = 'Auswahlansicht';
$string['slot_update_bundle_costs_more'] = 'Diese Änderung würde mehr kosten. Eine Buchung für mehrere Personen kann nur auf Slots verschoben werden, die nicht mehr kosten.';
$string['slot_update_button'] = 'Meine Buchung aktualisieren';
$string['slot_update_confirm_added'] = 'Hinzugefügt';
$string['slot_update_confirm_cancel_all'] = 'Diese Buchung wird damit vollständig storniert.';
$string['slot_update_confirm_moved'] = 'Verschoben nach';
$string['slot_update_confirm_net_charge'] = 'Zusätzlich zu zahlen: {$a}';
$string['slot_update_confirm_net_refund'] = 'Ihnen werden {$a} als Guthaben rückerstattet.';
$string['slot_update_confirm_removed'] = 'Storniert';
$string['slot_update_confirm_save'] = 'Aktualisierung bestätigen';
$string['slot_update_confirm_title'] = 'Buchungsaktualisierung bestätigen';
$string['slot_update_delta_label'] = 'Preisänderung';
$string['slot_update_locked_kept'] = 'Ein gesperrter Slot (Deadline überschritten) kann nicht storniert oder verschoben werden.';
$string['slot_update_no_add'] = 'Hier können keine Slots hinzugefügt werden – dafür ist „Book another slot". Dieser Tab bearbeitet nur deine aktuellen Slots.';
$string['slot_update_nochange'] = 'Es wurde nichts geändert.';
$string['slot_update_success_cancelled'] = 'Ihre Buchung wurde storniert.';
$string['slot_update_success_moved'] = 'Ihr Termin wurde auf {$a} verschoben.';
$string['slot_update_success_updated'] = 'Ihre Buchung wurde aktualisiert.';
$string['slot_update_tab'] = 'Ihre Slot(s) verschieben/stornieren';
$string['slot_update_unavailable'] = 'Ein ausgewählter Slot ist nicht mehr verfügbar.';
$string['slot_valid_duration'] = 'Dauer';
$string['slot_valid_duration_unit'] = 'Einheit';
$string['slot_valid_from'] = 'Gültig von';
$string['slot_valid_mode'] = 'Verfügbarkeitszeitraum';
$string['slot_valid_mode_fixed'] = 'Bis zu einem festen Datum';
$string['slot_valid_mode_help'] = 'Legen Sie fest, wie weit in die Zukunft Slots buchbar sind.<br><b>Bis zu einem festen Datum:</b> Slots werden bis zum gewählten Datum „Gültig bis“ angeboten.<br><b>Rollierende Dauer:</b> Slots werden für einen Zeitraum ab heute angeboten, z. B. die nächsten 3 Monate. Das Fenster wandert mit jedem Tag mit, sodass am Ende laufend neue Slots buchbar werden, ohne dass die Buchungsoption verlängert werden muss.';
$string['slot_valid_mode_rolling'] = 'Rollierende Dauer (ab heute gerechnet)';
$string['slot_valid_unit_days'] = 'Tage';
$string['slot_valid_unit_months'] = 'Monate';
$string['slot_valid_unit_weeks'] = 'Wochen';
$string['slot_valid_until'] = 'Gültig bis';
$string['slot_week_overview'] = 'Wochenübersicht';
$string['slotbooking'] = 'Slot-Buchung Einstellungen';
$string['slotbooking_invert_selection'] = 'Auswahl umkehren';
$string['slotbooking_no_custom_day_available'] = 'Für diese Buchungsoption ist an diesem Tag kein Termin verfügbar.';
$string['slotbooking_prepage_description'] = 'Bitte wählen Sie einen verfügbaren Slot aus, bevor Sie mit der Buchung fortfahren.';
$string['slotbooking_sidebar_title'] = 'Buchungsoptionen';
$string['slotbooking_switched_option'] = 'Ihre vorherige Slot-Auswahl wurde zurückgesetzt, da Sie nur Slots einer einzigen Buchungsoption gleichzeitig buchen können.';
$string['slotbookingactive'] = 'Slot-Buchung aktivieren';
$string['slotbookingactive_desc'] = 'Aktiviert Slot-Buchungen auf der gesamten Website. Ist die Option aus, sind Slot-Buchungen überall deaktiviert (Optionstyp, Buchungsablauf, Agenten-Skill und Slot-Seiten) – auch mit PRO-Lizenz.';
$string['slotbookingdateswarning'] = 'Für diesen Slot-Typ werden keine Termine verwendet. Optionstermine sind nur erlaubt, wenn der Slot-Typ "Aus Optionsterminen (Sessions)" ist.';
$string['slotmove_cartitem_description'] = 'Slot-Wechsel von {$a->old} auf {$a->new}';
$string['slotmove_cartitem_title'] = 'Umbuchung: {$a}';
$string['slotmove_refunded'] = 'Ihnen wurden {$a} als Guthaben gutgeschrieben.';
$string['slotmovereason'] = 'Grund einer Verschiebung in einem Slot-verschoben-Ereignis. Leer, wenn kein Grund angegeben wurde.';
$string['slotsbooked'] = 'Gebuchte Slots aus einem Slot-gebucht-Ereignis, sonst die gebuchten Slots der Buchung (z. B. in der Buchungsbestätigung).';
$string['slotscancelled'] = 'Stornierte Slots aus einem Slot-storniert-Ereignis.';
$string['slotsmovedfrom'] = 'Aufgegebene Slots eines Slot-verschoben-Ereignisses (verschoben von). Nur die geänderten Slots.';
$string['slotsmovedto'] = 'Stattdessen gebuchte Slots eines Slot-verschoben-Ereignisses (verschoben nach). Nur die geänderten Slots.';
$string['sortableselect:add'] = 'Hinzufügen';
$string['sortableselect:added'] = 'Hinzugefügt: {$a}';
$string['sortableselect:choose'] = 'Auswählen...';
$string['sortableselect:empty'] = 'Nichts ausgewählt';
$string['sortableselect:invalid'] = 'Diese Werte können nicht ausgewählt werden: {$a}';
$string['sortableselect:legacy'] = 'nicht mehr verfügbar';
$string['sortableselect:move'] = 'Verschieben: {$a}';
$string['sortableselect:moved'] = '{$a->label}: Position {$a->position} von {$a->total}';
$string['sortableselect:movedown'] = 'Nach unten: {$a}';
$string['sortableselect:moveup'] = 'Nach oben: {$a}';
$string['sortableselect:remove'] = 'Entfernen: {$a}';
$string['sortableselect:removed'] = 'Entfernt: {$a}';
$string['sortbookingoptions'] = "Bitte die Buchungsoptionen in die richtige Reihenfolge bringen. Die Kurse können nur in der hier festgelegten Reihenfolge absolviert werden. Der oberste Kurs muss zuerst absolviert werden.";
$string['sortby'] = 'Sortieren nach';
$string['sortorder'] = 'Sortierreihenfolge';
$string['sortorder:asc'] = 'A&rarr;Z';
$string['sortorder:desc'] = 'Z&rarr;A';
$string['spaceleft'] = 'Platz verfügbar';
$string['spacesleft'] = 'Plätze verfügbar';
$string['sqlfilterbookingtimeonlypast'] = "Wenn Optionen wegen Buchungszeit ausgeblendet werden, nur vergangene Optionen ausblenden";
$string['sqlfilterbookingtimeonlypast_desc'] = "Wenn aktiviert, filtert die SQL-Logik für Buchungszeit nur Optionen heraus, deren Buchungsschluss bereits in der Vergangenheit liegt. Die Optionen mit Buchungsstart in der Zukunft bleiben sichtbar.";
$string['sqlfilterbookingtimeonlypast_help'] = 'Steuert das SQL-Filterverhalten für Buchungszeiten. <a href="{$a}" target="_blank">Buchungs-Einstellungen öffnen</a>.';
$string['sqlfiltercheckstring'] = 'Bookingoption ausblenden wenn diese Bedingung nicht erfüllt ist';
$string['sqlfiltercheckstringbookingtimeclosingonly'] = 'Buchungsoption nur ausblenden, wenn der Buchungsschluss in der Vergangenheit liegt.';
$string['sqlfiltercheckstringbookingtimeopeningandclosing'] = 'Buchungsoption ausblenden, wenn außerhalb der Buchungszeit (von Öffnung bis Schließung).';
$string['sqlfilterdisablednote'] = 'Die websiteweite Einstellung "{$a}" ist deaktiviert, daher hat diese Checkbox derzeit keine Wirkung. Der gespeicherte Wert bleibt erhalten.';
$string['sqlfilterdisablednoteadmin'] = 'Sie können sie in den <a href="{$a}">Buchungseinstellungen</a> aktivieren.';
$string['startdate'] = "Startdatum";
$string['starttime'] = "Startzeit";
$string['starttimenotset'] = 'Kursbeginn nicht festgelegt';
$string['status'] = 'Status';
$string['statusattending'] = "Teilgenommen";
$string['statuschangetext'] = 'Statusänderungsbenachrichtigung';
$string['statuschangetextmessage'] = 'Guten Tag, {$a->participant}!
Ihr Buchungsstatus hat sich geändert.
Ihr Buchungsstatus: {$a->status}
Teilnehmer/in:   {$a->participant}
Buchungsoption: {$a->title}
Termin:  {$a->startdate} {$a->starttime} - {$a->enddate} {$a->endtime}
Link zur Buchungsoption: {$a->gotobookingoption}
';
$string['statuschangetextsubject'] = 'Buchungstatus für {$a->title} geändert';
$string['statuscheckedin'] = "Eingelassen";
$string['statuscomplete'] = "Abgeschlossen";
$string['statusexcused'] = "Entschuldigt";
$string['statusfailed'] = "Nicht erfolgreich";
$string['statusincomplete'] = "Nicht abgeschlossen";
$string['statusnoshow'] = "Nicht teilgenommen";
$string['statusnotset'] = "Kein Status";
$string['statusunknown'] = "Unbekannt";
$string['sthwentwrongwithplaceholder'] = '';
$string['studentbooked'] = 'Nutzer:innen, die gebucht haben';
$string['studentbookedandwaitinglist'] = 'Nutzer:innen, die gebucht haben oder auf der Warteliste sind';
$string['studentdeleted'] = 'Nutzer:innen, die bereits entfernt wurden';
$string['studentnotificationlist'] = 'Nutzer:innen auf der Benachrichtigungsliste';
$string['studentwaitinglist'] = 'Nutzer:innen auf der Warteliste';
$string['subbookingadditemformlink'] = "Verbindung zum Formular dieser Buchungsoption";
$string['subbookingadditemformlink_help'] = "Wählen Sie das Formularelement, das Sie mit dieser Zusatzbuchung verbinden wollen. Die Zusatzbuchung wird nur angezeigt, wenn die Nutzer:in davor den entsprechenden Wert im Formular gewählt hat.";
$string['subbookingadditemformlinkvalue'] = "Wert, der im Formular ausgewählt sein soll";
$string['subbookingadditionalitem'] = "Buche zusätzlichen Artikel";
$string['subbookingadditionalitem_desc'] = "Diese zusätzliche Buchung erlaubt einen weiten Artiekl zu buchen, etwa einen besseren Platz oder zusätzliches Material.";
$string['subbookingadditionalitemdescription'] = "Beschreiben Sie hier den zusätzlich buchbaren Artikel:";
$string['subbookingadditionalperson'] = "Buche zusätzliche Person";
$string['subbookingadditionalperson_desc'] = "Buchen Sie Plätze für zusätzliche Personen, z.B. für Familienmitglieder.";
$string['subbookingadditionalpersondescription'] = "Beschreiben Sie die Buchungsmöglichkeit.";
$string['subbookingadditionalpersonmaxpersons'] = "Maximale Anzahl zusätzlicher Personen";
$string['subbookingadditionalpersonmaxpersons_error'] = 'Geben Sie eine ganze Zahl ein oder lassen Sie das Feld leer, um die Einstellung der Website zu verwenden.';
$string['subbookingadditionalpersonmaxpersons_help'] = 'Wie viele zusätzliche Personen bei dieser Buchung hinzugefügt werden können. Jede Person belegt einen Platz der Buchungsoption. Lassen Sie das Feld leer oder geben Sie 0 ein, um die Einstellung der Website zu verwenden (derzeit {$a}).';
$string['subbookingadditionalpersonmaxpersonssetting'] = 'Zusätzliche Personen buchen: maximale Anzahl an Personen';
$string['subbookingadditionalpersonmaxpersonssetting_desc'] = 'Die höchste Anzahl an zusätzlichen Personen (z. B. Familienmitglieder), die bei der Zusatzbuchung „Buche zusätzliche Person“ hinzugefügt werden kann. Jede Person belegt einen Platz der Buchungsoption. Dieser Wert gilt als Standard für alle Buchungsoptionen. Für eine einzelne Buchungsoption können Sie einen anderen Wert festlegen: Bearbeiten Sie die Buchungsoption, öffnen Sie unter „Zusatzbuchungen“ die Zusatzbuchung und tragen Sie bei „Maximale Anzahl zusätzlicher Personen“ eine Zahl ein. Ist dieses Feld leer oder 0, wird dieser Standardwert verwendet.';
$string['subbookingaddpersons'] = "Füge Person(en) hinzu";
$string['subbookingaddpersonsnoplaceleft'] = "Es sind keine Plätze mehr für zusätzliche Personen frei.";
$string['subbookingaddpersonsoneplaceleft'] = "Es ist nur noch 1 Platz für zusätzliche Personen frei.";
$string['subbookingaddpersonsplacesleft'] = 'Es sind nur noch {$a} Plätze für zusätzliche Personen frei.';
$string['subbookingbookedpersons'] = "Die folgenden Personen werden hinzugefügt:";
$string['subbookingduration'] = "Dauer in Minuten";
$string['subbookingname'] = "Name der Zusatzbuchung";
$string['subbookings'] = "Zusatzbuchungen";
$string['subbookings_desc'] = 'Schalten Sie Zusatzbuchungen wie z.B. zusätzlich buchbare Items oder Slot-Buchungen für bestimmte Zeiten (z.B. für Tennisplätze) frei.';
$string['subbookingsheader'] = 'Zusatzbuchungen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['subbookingtimeslot'] = "Zeitfenster Buchung";
$string['subbookingtimeslot_desc'] = "Mit dieser Funktion kann die Dauer von buchbaren Zeitfenstern für jedes Datum der Buchungsoption festgelegt werden.";
$string['subject'] = 'Betreff';
$string['submit'] = 'Bestätigen';
$string['submitandadd'] = 'Neue Buchungsoption anlegen';
$string['submitandgoback'] = 'Formular schließen';
$string['submitandstay'] = 'Formular weiterbearbeiten';
$string['subplugintype_bookingextension'] = 'Booking-Erweiterung';
$string['subplugintype_bookingextension_plural'] = 'Booking-Erweiterungen';
$string['subscribealreadybooked'] = '(ist bereits gebucht)';
$string['subscribebookedxtimes'] = '({$a} mal gebucht)';
$string['subscribersto'] = 'Trainer:innen für \'{$a}\'';
$string['subscribetocourse'] = 'Nutzer:innen in den Kurs einschreiben';
$string['subscribetocoursebody'] = 'Wollen Sie die ausgewählten Nutzer:innen wirklich in den mit dieser Buchungsoption verbundenen Kurs einschreiben?';
$string['subscribeuser'] = 'Wollen Sie diese User wirklich in diesen Kurs einschreiben';
$string['substitutions'] = 'Vertretung(en)';
$string['successfulcalculation'] = 'Preise erfolgreich neu berechnet!';
$string['successfulldeleted'] = 'Kategorie wurde erfolgreich gelöscht!';
$string['successfullybooked'] = 'Erfolgreich gebucht';
$string['successfullysorted'] = 'Erfolgreich sortiert';
$string['sucesfullcompleted'] = 'Die Aktivität wurde für die Benutzer:innen erfolgreich abgeschlossen.';
$string['sucesfullytransfered'] = 'Die Benutzer:innen wurden erfolgreich übertragen.';
$string['sucessfullybooked'] = 'Erfolgreich gebucht';
$string['sumunits'] = 'Summe UE';
$string['sunday'] = 'Sonntag';
$string['supervisorteam'] = 'Team der Vorgesetzten';
$string['switchedtobookingstracker'] = 'Alle Links auf die gebuchten Nutzer:innen führen jetzt zum Buchungstracker. Das lässt sich in den Booking-Einstellungen der Website-Administration rückgängig machen.';
$string['switchtemplates'] = 'Nutzer:innen können die Ansicht wechseln';
$string['switchtemplates_help'] = 'Aktivieren Sie diese Einstellung, um es Nutzer:innen zu ermöglichen zwischen verschiedenen Ansichten zu wechseln.
Definieren Sie im nächsten Schritt die Ansichten zwischen denen gewechselt werden kann.';
$string['switchtemplatesselection'] = 'Ansichten zwischen denen gewechselt werden kann';
$string['switchtemplatesselection_help'] = 'Wählen Sie die Ansichten aus, zwischen denen Nutzer:innen wechseln können.';
$string['switchtobookingstracker'] = 'Dauerhaft auf den Buchungstracker umstellen';
$string['switchtobookingstrackerconfirm'] = 'Das gilt für die ganze Website: Alle Links auf die gebuchten Nutzer:innen von Buchungsoptionen führen dann zum Buchungstracker statt zu „Buchungen verwalten“ – für alle Nutzer:innen und alle Buchungsinstanzen. Rückgängig machen lässt sich das unter Website-Administration > Plugins > Aktivitäten > Buchung (Einstellung „Buchungstracker statt „Buchungen verwalten““).';
$string['syncactionenrol'] = 'Einbuchen';
$string['syncactionunenrol'] = 'Ausbuchen';
$string['syncactivaterule'] = 'Sync-Regel aktivieren';
$string['syncaddrule'] = 'Sync-Regel hinzufügen';
$string['syncapplycurrentmembers'] = 'Regel sofort auf aktuelle Mitglieder der Quelle anwenden';
$string['synccohortgroupenrolmentblocked'] = 'Die Sync-Einbuchung wurde durch Verfügbarkeitsbedingungen oder Kapazität blockiert.';
$string['syncconditionpolicy'] = 'Verfügbarkeitsbedingungen';
$string['syncconditionpolicy_override'] = 'Überschreiben (Verfügbarkeitsbedingungen ignorieren)';
$string['syncconditionpolicy_respect'] = 'Beachten (blockierte Nutzer:innen überspringen)';
$string['syncdeletemodemanual'] = 'Zu manuellen Buchungen konvertieren (Regelzugehörigkeit zurücksetzen)';
$string['syncdeletemodeorphan'] = 'Unverändert lassen (Regel-ID bleibt als Referenz, Regel ist inaktiv)';
$string['syncdeletemodeunenrol'] = 'Betroffene Nutzer:innen austragen (Buchungsantworten auf gelöscht setzen)';
$string['syncdeleterule'] = 'Sync-Regel löschen';
$string['syncdiagnosticsheader'] = 'Sync-Diagnose (letzte Versuche)';
$string['syncdisableallrules'] = 'Alle Sync-Regeln deaktivieren';
$string['synceditrule'] = 'Sync-Regel bearbeiten';
$string['syncenabled'] = 'Automatische Synchronisierung für diese Buchung aktivieren';
$string['syncenrolaction'] = 'Nutzer:innen einbuchen, wenn sie zur Quelle hinzugefügt werden';
$string['syncenrolmentblockeddesc'] = 'Eine Sync-Einbuchung wurde blockiert. Grund: {$a}';
$string['syncmanagementempty'] = 'Keine Sync-Regeln für diese Option konfiguriert.';
$string['syncmanagementheader'] = 'Verwaltung der Sync-Regeln';
$string['syncreasonalreadyenrolled'] = 'Nutzer:in ist bereits in dieser Option eingebucht';
$string['syncreasonalreadyremoved'] = 'Buchung wurde bereits entfernt';
$string['syncreasonblockedcapacityorstate'] = 'Buchungsoption voll oder geschlossen';
$string['syncreasonblockedcondition'] = 'Verfügbarkeitsbedingung blockiert';
$string['syncreasonblockedinvalidoption'] = 'Ungültige Buchungsoption';
$string['syncreasonblockedlock'] = 'Buchungsoption war ausgelastet, die nächste Synchronisation versucht es erneut';
$string['syncreasonblockednotsyncowned'] = 'Buchung gehört nicht dieser Sync-Regel';
$string['syncreasonok'] = 'Erfolg';
$string['syncruleactionrequired'] = 'Mindestens eine Sync-Aktion auswählen (Einbuchen oder Ausbuchen).';
$string['syncruleactivateconfirm'] = 'Diese Sync-Regel wird aktiviert. Optional kann sie sofort auf die aktuelle Quellenmitgliedschaft angewendet werden.';
$string['syncruleactivated'] = 'Sync-Regel aktiviert. Der rückwirkende Sync hat {$a->enrolattempted} Einbuchung(en) und {$a->unenrolattempted} Austragung(en) geprüft.';
$string['syncruleactivateimpact'] = 'Wenn Sie den rückwirkenden Sync jetzt ausführen, werden bis zu {$a->currentmembers} aktuelle Quellenmitglied(er) für die Einbuchung und {$a->ownedoutsidesource} regelgebundene Buchung(en) außerhalb der Quelle für die Austragung geprüft.';
$string['syncruleactivateretroactive'] = 'Rückwirkenden Sync jetzt ausführen';
$string['syncruleactivateretroactivedesc'] = 'Aktuelle Quellenmitglieder einbuchen und Nutzer:innen austragen, die noch dieser Regel gehören, aber nicht mehr in der aktuellen Kohorte/Gruppe sind.';
$string['syncruleactive'] = 'Aktiv';
$string['syncrulealreadyexists'] = 'Für diese Quelle existiert bereits eine Sync-Regel.';
$string['syncruledeleteconfirm'] = 'Diese Sync-Regel wird dauerhaft gelöscht. Wählen Sie, wie mit Buchungen dieser Regel verfahren werden soll.';
$string['syncruledeleted'] = 'Sync-Regel gelöscht. {$a} verknüpfte Buchung(en) waren betroffen.';
$string['syncruledeleteimpact'] = 'Diese Regel besitzt aktuell {$a} Buchungsantwort(en).';
$string['syncruledeletemode'] = 'Behandlung bestehender Buchungen';
$string['syncrulesaved'] = 'Sync-Regel gespeichert.';
$string['syncrulesconfigured'] = 'Konfigurierte Sync-Regeln';
$string['syncrulesdisabled'] = 'Alle Sync-Regeln deaktiviert.';
$string['syncrulesource'] = 'Quelle';
$string['syncsourceselect'] = 'Quelle';
$string['syncsourcetype'] = 'Quellentyp';
$string['syncsourcetypecohort'] = 'Kohorte';
$string['syncsourcetypecourse'] = 'Kurseinschreibung';
$string['syncsourcetypegroup'] = 'Gruppe';
$string['syncunenrolaction'] = 'Nutzer:innen ausbuchen, wenn sie von der Quelle entfernt werden';
$string['system'] = 'System';
$string['tableheadercourseendtime'] = 'Kursende';
$string['tableheadercoursestarttime'] = 'Kursbeginn';
$string['tableheadermaxanswers'] = 'Verfügbare Plätze';
$string['tableheadermaxoverbooking'] = 'Wartelistenplätze';
$string['tableheaderminanswers'] = 'Mindestteilnehmerzahl';
$string['tableheaderteacher'] = 'Trainer:in(nen)';
$string['tableheadertext'] = 'Kursbezeichnung';
$string['tableheaderwaitforconfirmation'] = 'Warten auf Bestätigung';
$string['tabwhatsnew'] = 'Buchungs-Tab: "Was ist neu?"';
$string['tabwhatsnew_desc'] = 'Sie können diesen Tab verwenden, um Benutzer:innen alle neuen Buchungen anzuzeigen,
die innerhalb der letzten X Tage (die Anzahl können Sie hier angeben) auf sichtbar gesetzt ODER erstellt wurden.
<span class="text-danger">Denken Sie daran, den Tab in den Einstellungen Ihrer Buchungsinstanz hinzuzufügen, nachdem Sie ihn aktiviert haben.</span>';
$string['tabwhatsnewdays'] = 'Anzahl Tage für "Was ist neu?"';
$string['tabwhatsnewdays_desc'] = 'Geben Sie die Anzahl an Tagen in der Vergangenheit an bis wann eine Buchungsoption als neu gilt.
Beispiel: Wenn Sie hier 30 angeben, dann werden Buchungsoptionen, die vor mehr als 30 Tagen auf sichtbar gestellt (oder erstellt) wurden,
im "Was ist neu?"-Tab nicht angezeigt. 0 bedeutet, dass nur Buchungsoptionen angezeigt werden, die heute erstellt oder auf sichtbar gestellt wurden.';
$string['tagdeleted'] = 'Die Tag-Vorlage wurde gelöscht!';
$string['tagnotfoundindb'] = 'Tag konnte nicht gefunden werden oder existiert nicht.';
$string['tagsuccessfullysaved'] = 'Schlagwort erfolgreich gespeichert.';
$string['tagtag'] = 'Schlagwort';
$string['tagtemplates'] = 'Schlagwort Vorlagen';
$string['tagtext'] = 'Schlagwort-Text';
$string['taken'] = 'gebucht';
$string['takesplace'] = 'Findet statt';
$string['takesplaceno'] = 'Findet nicht statt';
$string['takesplaceyes'] = 'Findet statt';
$string['taskadhocresetoptiondatesforsemester'] = 'Adhoc task: Termine zurücksetzen und neu erstellen';
$string['taskbackfillusercalendareventsadhoc'] = 'Booking: Fehlende persönliche Kalendereinträge für zukünftige Termine erstellen (Adhoc-Task)';
$string['taskbulkcheckcleanup'] = 'Buchung: Massenversand-Prüfung aufräumen';
$string['taskbulkcheckreminder'] = 'Buchung: an zurückgestellte Regel-Mails erinnern';
$string['taskcheckanswers'] = 'Booking: Antworten prüfen';
$string['taskcleanbookingdb'] = 'Booking: Datenbank aufräumen';
$string['taskcleanupinvalidscheduledmails'] = 'Booking: Ungültige geplante E-Mails bereinigen';
$string['taskcleanuppendingprebookingdata'] = 'Booking: Abgelaufene Daten von Warenkorb-Reservierungen löschen';
$string['taskconfirmbookinganswerbymailbyruleadhoc'] = 'Booking: Freischalten von Warteliste via Regel erteilen (Adhoc-Task)';
$string['taskcreatecachereportsnapshot'] = 'Booking: Snapshot für den Cache-Bericht erstellen';
$string['taskcreateoptionfornewcourse'] = 'Booking: Buchungsoption für einen neuen Kurs in einem verknüpften Kursbereich erstellen (Adhoc-Task)';
$string['taskenrolbookeduserstocourse'] = 'Booking: Gebuchte User in Kurs einschreiben';
$string['taskenrolmentsyncinstance'] = 'Booking: Einstellung zur Synchronisation der Kurseinschreibungen einer Buchungsinstanz anwenden (Adhoc-Task)';
$string['taskexecutebulkoperationsadhoc'] = 'Booking: Bulk-Operationen auf Buchungsoptionen ausführen (Adhoc-Task)';
$string['taskexpirewaitlistofferadhoc'] = 'Booking: Wartelisten-Angebot ablaufen lassen (Adhoc-Task)';
$string['taskfinalizeconnectedcoursenaming'] = 'Booking: Benennung des verbundenen Kurses nach dem Kopieren erneut anwenden (Adhoc-Task)';
$string['taskfinalizetemplatecourse'] = 'Booking: Aus Vorlage erstellten Kurs finalisieren (Adhoc-Task)';
$string['taskprocesssourcemembershipsyncadhoc'] = 'Booking: Quellenmitgliedschafts-Sync verarbeiten (Adhoc-Task)';
$string['taskpurgecampaigncaches'] = 'Booking: Caches für Buchungskampagne leeren';
$string['taskrecalculateprices'] = 'Preise einer Buchungsaktivität werden mit der Preisformel neu berechnet';
$string['taskreconcilecourseenrolmentsync'] = 'Booking: Kurseinschreibungen erneut mit automatisch erstellten Buchungsoptionen synchronisieren';
$string['taskremoveactivitycompletion'] = 'Booking: Activitätsabschluss entfernen';
$string['taskremoveresponsesonunenrol'] = 'Booking: Buchungsantworten nach Kurs-Abmeldung entfernen (Adhoc-Task)';
$string['taskrequeuerulemailsadhoc'] = 'Booking: Geplante Mails einer Buchungsregel erneut einreihen (Adhoc-Task)';
$string['tasksendcompletionmails'] = 'Booking: Abschluss-Mails versenden';
$string['tasksendconfirmationmails'] = 'Booking: Bestätigungs-Mails versenden';
$string['tasksendmailbyruleadhoc'] = 'Booking: Mail via Regel versenden (Adhoc-Task)';
$string['tasksendnotificationmails'] = 'Booking: Benachrichtigungs-Mails versenden';
$string['tasksendremindermails'] = 'Booking: Erinnerungs-Mails versenden';
$string['tasksendticketbyruleadhoc'] = 'Booking: Ticket via Regel versenden (Adhoc-Task)';
$string['taskstoreuserprofilefieldbaselineadhoc'] = 'Booking: Werte von Profilfeldern für Buchungsregeln merken (Adhoc-Task)';
$string['tasksyncautocreatecategory'] = 'Booking: Kurse eines verknüpften Kursbereichs mit einer Buchungsinstanz synchronisieren (Adhoc-Task)';
$string['tasksynccourseenrolments'] = 'Booking: Kurseinschreibungen mit der automatisch erstellten Buchungsoption synchronisieren (Adhoc-Task)';
$string['tasktriggeruserprofilefieldeventsadhoc'] = 'Booking: Events für geänderte Profilfelder auslösen (Adhoc-Task)';
$string['taskupdateteachercalendarentries'] = 'Booking: Kalendereinträge der Trainer:innen aktualisieren (Adhoc-Task)';
$string['taskwaitlistheartbeat'] = 'Booking: Wartelisten-Heartbeat (Selbstreparatur)';
$string['teacher'] = 'Trainer:in';
$string['teacherdescription'] = 'Beschreibung';
$string['teacherhourslabel'] = 'Stunden';
$string['teachernames'] = 'Alle Trainer:innen der Buchungsoption, durch Kommas getrennt (nur die Namen, ohne Überschrift).';
$string['teachernotfound'] = 'Trainer:in konnte nicht gefunden werden oder existiert nicht.';
$string['teacherpageshiddenbookingids'] = 'Buchungsinstanzen, die auf Trainer:innen-Seiten nicht angezeigt werden sollen';
$string['teacherpagevisibilitymode'] = 'Sichtbarkeit versteckter Optionen für zugewiesene Trainer:innen auf dem eigenen Trainerprofil';
$string['teacherpagevisibilitymode:both'] = 'Auf dem eigenen Trainerprofil können zugewiesene Trainer:innen vollständig unsichtbare und nur über direkten Link sichtbare Optionen sehen';
$string['teacherpagevisibilitymode:default'] = 'Standardverhalten (versteckte Optionen bleiben versteckt)';
$string['teacherpagevisibilitymode:directlinkonly'] = 'Auf dem eigenen Trainerprofil können zugewiesene Trainer:innen nur über direkten Link sichtbare Optionen sehen';
$string['teacherpagevisibilitymode:fullyinvisible'] = 'Auf dem eigenen Trainerprofil können zugewiesene Trainer:innen vollständig unsichtbare Optionen sehen';
$string['teacherpagevisibilitymode_desc'] = 'Bestimmt, welche versteckten Buchungsoptionen einbezogen werden, wenn ein Sichtbarkeits-Override-Modus verwendet wird. Aktueller Anwendungsfall: zugewiesene Trainer:innen auf dem eigenen öffentlichen Trainerprofil. Diese Einstellung gilt nicht beim Anzeigen anderer Trainerprofile, und es werden nur Optionen angezeigt, bei denen die Trainer:in zugewiesen ist. Dieselben Sichtbarkeitsmodi können künftig auch in anderen Listen-Kontexten wiederverwendet werden. Diese Einstellung beeinflusst nicht Benutzer:innen mit der Berechtigung \'canseeinvisibleoptions\', die immer alle versteckten Optionen sehen können';
$string['teacherroleid'] = 'Wähle folgende Rolle, um Lehrkräfte in einen ggf. neu angelegten Kurs einzuschreiben.';
$string['teachers'] = 'Trainer:innen';
$string['teachersallowmailtobookedusers'] = 'Trainer:innen erlauben, eine Direkt-Mail an gebuchte Nutzer:innen zu senden';
$string['teachersallowmailtobookedusers_desc'] = 'Wenn Sie diese Einstellung aktivieren, können Trainer:innen eine Direktnachricht
mit ihrem eigenen Mail-Programm an gebuchte Nutzer:innen senden - die E-Mail-Adressen der gebuchten Nutzer:innen werden dadurch sichtbar.
<span class="text-danger"><b>Achtung:</b> Dies könnte ein Datenschutz-Problem darstellen. Aktivieren Sie dies nur,
wenn es die Datenschutzbestimmungen Ihrer Organisation erlauben.</span>';
$string['teachersbookingoptionsfromcondition'] = 'Referent:innen: ';
$string['teacherscertificate'] = 'Referent:innen';
$string['teacherscommaseparated'] = 'Trainer:innen (durch Komma getrennt)';
$string['teachersettings'] = 'Trainer:innen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['teachersettings_desc'] = 'Trainer:innen-spezifische Einstellungen.';
$string['teachersforoption'] = 'Trainer:innen';
$string['teachersforoption_help'] = '<b>ACHTUNG:</b> Wenn Sie hier Trainer:innen hinzufügen werden diese im Training-Journal <b>zu JEDEM ZUKÜNFTIGEN Termin hinzugefügt</b>.
Wenn Sie hier Trainer:innen löschen, werden diese im Training-Journal <b>von JEDEM ZUKÜNFTIGEN Termin entfernt</b>.';
$string['teachersinstanceconfig'] = 'Bearbeite Buchungsoptionsformular';
$string['teachersinstancereport'] = 'Trainer:innen-Gesamtbericht';
$string['teachersinstancereport:subtitle'] = '<strong>Hinweis:</strong> Die Anzahl der UE berechnet sich anhand des gesetzten Terminserien-Textfeldes (z.B. "Mo, 16:00-17:30")
und der in den <a href="{$a}" target="_blank">Einstellungen festgelegten Dauer</a> einer UE. Für Blockveranstaltungen oder
Buchungsoptionen bei denen das Feld nicht gesetzt ist, können die UE nicht berechnet werden!';
$string['teacherslinkonteacher'] = 'Links zu Trainer:innen-Seiten hinzufügen';
$string['teacherslinkonteacher_desc'] = 'Sind bei einer Buchungsoption Trainer:innen definiert, so werden die Namen automatisch mit einer Überblicksseite für diese Trainer:innen verknüpft.';
$string['teachersnologinrequired'] = 'Einloggen bei Trainer:innen-Seiten nicht notwendig';
$string['teachersnologinrequired_desc'] = 'Wenn Sie diese Einstellung aktivieren, dann können die Trainer:innen-Seiten auch von
nicht-eingeloggten Benutzer:innen gesehen werden.';
$string['teachersorder'] = 'Reihenfolge der Trainer:innen <span class="badge bg-success text-light"><i class="fa fa-cogs" aria-hidden="true"></i> PRO</span>';
$string['teachersorder:savefirst'] = 'Sobald in dieser Buchungsoption mindestens zwei Trainer:innen gespeichert sind, können Sie hier ihre Reihenfolge festlegen. Ohne eigene Reihenfolge werden Trainer:innen nach Namen sortiert. Oben neu ausgewählte Trainer:innen erscheinen hier erst nach dem Speichern.';
$string['teachersorder_help'] = 'Bringen Sie die Trainer:innen in die Reihenfolge, in der sie überall angezeigt werden, wo die Buchungsoption dargestellt wird (Listen und Shortcodes, Seite der Buchungsoption, Platzhalter wie {teachers} in E-Mails).<br><br>Aufgelistet sind nur Trainer:innen, die in dieser Buchungsoption bereits gespeichert sind. Oben neu hinzugefügte Trainer:innen erscheinen hier nach dem Speichern, am Ende der Liste. Hinzufügen und Entfernen ist nur im Feld darüber möglich, nicht hier.<br><br>Ohne eigene Reihenfolge (oder wenn Ihre Reihenfolge der Sortierung nach Namen entspricht) werden Trainer:innen nach Nachname und Vorname sortiert.';
$string['teachersshowemails'] = 'E-Mail-Adressen von Trainer:innen immer anzeigen';
$string['teachersshowemails_desc'] = 'Wenn Sie diese Einstellung aktivieren, dann werden allen Benutzer:innen die E-Mail-Adressen der Trainer:innen
angezeigt, selbst wenn diese nicht eingeloggt sind. <span class="text-danger"><b>Achtung:</b> Dies könnte ein Datenschutz-Problem darstellen. Aktivieren Sie dies nur,
wenn es die Datenschutzbestimmungen Ihrer Organisation erlauben.</span>';
$string['teachingconfigforinstance'] = 'Bearbeite Buchungsoptionsformular für ';
$string['teachingreportforinstance'] = 'Trainer:innen-Gesamtbericht für ';
$string['teachingreportfortrainer'] = 'Leistungs-Report für Trainer:in';
$string['teachingreportfortrainer:subtitle'] = '<strong>Hinweis:</strong> Sie können die Dauer einer Unterrichtseinheit
in den Einstellungen anpassen. (Z.B. 45 statt 60 Minuten).<br/>
<a href="{$a}" target="_blank">
&gt;&gt; Zu den Einstellungen...
</a>';
$string['teamsmeeting'] = 'Teams-Meeting';
$string['template'] = 'Template';
$string['templatecategoryname'] = 'Kurzname der Kurskategorie, in der sich die Vorlagenkurse befinden.';
$string['templatecategoryname_desc'] = 'Buchungsoptionen können mit Moodle-Kursen verknüpft werden. Dieses Feature erlaubt es, die Kurse beim ersten Speichern der Buchungsoption zu erstellen.';
$string['templatecoursestillduplicating'] = 'Der aus einer Vorlage erstellte Kurs wird noch dupliziert. Der Task wird automatisch wiederholt.';
$string['templatedeleted'] = 'Vorlage wurde gelöscht!';
$string['templatefile'] = 'Datei für Vorlage';
$string['templatesuccessfullysaved'] = 'Vorlage wurde gespeichert';
$string['terminated'] = 'Beendet';
$string['text'] = 'Titel';
$string['textarea'] = "Textbereich";
$string['textdependingonstatus'] = 'Statusabhängiger Buchungsoptionstext ';
$string['textfield'] = 'Eingabezeile';
$string['thankyoubooked'] = '<i class="fa fa-3x fa-calendar-check-o text-success" aria-hidden="true"></i><br><br>
Vielen Dank! Sie haben <b>{$a}</b> erfolgreich gebucht.';
$string['thankyoucheckout'] = '<i class="fa fa-3x fa-shopping-cart text-success" aria-hidden="true"></i><br><br>
Vielen Dank! Sie haben <b>{$a}</b> in den Warenkorb gelegt. Klicken Sie nun auf <b>"Weiter zur Bezahlung"</b>
 um den Buchungsvorgang fortzusetzen.';
$string['thankyouerror'] = '<i class="fa fa-3x fa-frown-o text-danger" aria-hidden="true"></i><br>
Leider ist bei der Buchung von <b>{$a}</b> ein Fehler aufgetreten.';
$string['thankyouwaitinglist'] = '<i class="fa fa-3x fa-clock-o text-primary" aria-hidden="true"></i><br><br>
Sie wurden zur Warteliste von <b>{$a}</b> hinzugefügt. Sollte jemand ausfallen, rücken Sie automatisch nach.';
$string['thisinstance'] = 'Diese Buchung';
$string['thursday'] = 'Donnerstag';
$string['ticket'] = 'Ticket-Design';
$string['ticket_help'] = 'Die Zertifikatsvorlage, die als Layout für das Eintrittsticket verwendet wird. Leer lassen, wenn für diese Buchungsoption keine Tickets erstellt werden sollen.';
$string['ticketalreadypresent'] = 'Bereits eingelassen um {$a}';
$string['ticketbutton'] = 'Ticket';
$string['ticketbuttoncolumn'] = 'Ticket (Download-Button)';
$string['ticketcode'] = 'Ticket-Code';
$string['ticketconfiguredviarule'] = 'Tickets werden automatisch erstellt, sobald jemand diese Option bucht. Für den Versand legen Sie eine Buchungsregel an, die auf das Ereignis „Eintrittsticket erstellt“ reagiert und die Aktion „Ticket senden“ verwendet.';
$string['ticketconfirmentry'] = 'Einlass bestätigen';
$string['ticketconfirmidentity'] = 'Identitätsprüfung verlangen';
$string['ticketconfirmidentity_help'] = 'Wenn aktiviert, zeigt der Scanner die Identitätsdaten der Person (wie in den Website-Einstellungen konfiguriert) auch bei nicht personalisierten Tickets an, und der Einlass wird erst gespeichert, nachdem das Einlasspersonal die Person an der Tür ausdrücklich bestätigt hat. Sinnvoll für Prüfungen und andere Veranstaltungen mit Identitätspflicht. Ist weder diese Option noch „Personalisiertes Ticket“ aktiviert, wird beim Scan sofort eingelassen, ohne Bestätigung durch das Einlasspersonal.';
$string['ticketconfirmidentitylabel'] = 'Identitätsdaten immer anzeigen und vor dem Einlass eine ausdrückliche Bestätigung verlangen';
$string['ticketcreated'] = 'Eintrittsticket erstellt';
$string['ticketcreateddesc'] = 'Für die Person mit ID \'{$a->relateduserid}\' wurde für die Buchungsoption mit ID \'{$a->optionid}\' das Eintrittsticket mit ID \'{$a->objectid}\' erstellt.';
$string['ticketdownload'] = 'Ticket herunterladen';
$string['ticketentryrejected'] = 'Einlass verweigert';
$string['ticketextrainfo'] = 'Zusätzliche Ticketinformationen';
$string['ticketextrainfo_help'] = 'Freier Text, der auf dem Ticket gedruckt wird, zum Beispiel Einlassregeln oder Anfahrtshinweise. Damit er sichtbar wird, muss das Ticket-Design ein Feld-Element mit „Zusätzliche Ticketinformationen“ enthalten.';
$string['ticketfilenameprefix'] = 'ticket';
$string['ticketheader'] = 'Ticketing';
$string['ticketholder'] = 'Ticketinhaber:in';
$string['ticketidentityfullname'] = 'Vollständiger Name';
$string['ticketidentitypicture'] = 'Profilbild';
$string['ticketissuedon'] = 'Ausgestellt am';
$string['ticketnofile'] = 'Das Ticket-PDF wurde noch nicht erstellt.';
$string['ticketnotfound'] = 'Kein gültiges Ticket';
$string['ticketpersonalized'] = 'Personalisiertes Ticket';
$string['ticketpersonalized_help'] = 'Ein personalisiertes Ticket gilt nur für die Person, für die es erstellt wurde, und darf nicht weitergegeben oder weiterverkauft werden. Das steht auf der öffentlichen Prüfseite, damit Kaufinteressierte erkennen, dass ein angebotenes Ticket nicht rechtmäßig den Besitzer wechseln kann.';
$string['ticketpersonalizedlabel'] = 'Nur gültig für die registrierte Person';
$string['ticketregenerate'] = 'Ticket neu erstellen';
$string['ticketrejected'] = 'Eintrittsticket abgelehnt';
$string['ticketrejectedinfo'] = 'Die Person mit ID \'{$a->scanner}\' hat das Eintrittsticket von {$a->relateduser} für die Buchungsoption mit ID \'{$a->optionid}\' abgelehnt (Termin-ID \'{$a->optiondateid}\').';
$string['ticketrejectentry'] = 'Ablehnen';
$string['ticketrevoked'] = 'Dieses Ticket wurde am {$a} storniert und ist nicht mehr gültig.';
$string['ticketscanafter'] = 'Scanner verfügbar nach jedem Termin';
$string['ticketscanafter_help'] = 'Wie lange nach Ende jedes Termins dieser Option der Ticket-Scanner verfügbar bleibt. 0 bedeutet unbegrenzt. Optionen ohne Termine können immer gescannt werden.';
$string['ticketscanbefore'] = 'Scanner verfügbar vor jedem Termin';
$string['ticketscanbefore_help'] = 'Wie lange vor Beginn jedes Termins dieser Option der Ticket-Scanner geöffnet ist. 0 bedeutet unbegrenzt. Optionen ohne Termine können immer gescannt werden.';
$string['ticketscanned'] = 'Eintrittsticket gescannt';
$string['ticketscannedinfo'] = 'Die Person mit ID \'{$a->scanner}\' hat {$a->relateduser} per Eintrittsticket für die Buchungsoption mit ID \'{$a->optionid}\' eingelassen (Termin-ID \'{$a->optiondateid}\').';
$string['ticketscanner'] = 'Ticket-Scanner';
$string['ticketscannercheckedin'] = 'Eingelassen';
$string['ticketscannerclose'] = 'Schließen';
$string['ticketscannerclosed'] = 'Der Ticket-Scanner ist für diese Veranstaltung derzeit nicht verfügbar.';
$string['ticketscannerclosednextopen'] = 'Er öffnet am {$a}.';
$string['ticketscannerconfirmprompt'] = 'Bestätigen, um für diesen Termin einzulassen.';
$string['ticketscannercounter'] = 'Eingelassen: {$a->present} / {$a->booked}';
$string['ticketscannerdate'] = 'Termin';
$string['ticketscannerdatepresent'] = '{$a} (eingelassen)';
$string['ticketscannerduplicate'] = 'Gerade eben schon gescannt.';
$string['ticketscannererror'] = 'Ticket konnte nicht geprüft werden. Bitte erneut versuchen.';
$string['ticketscannerforoption'] = 'Tickets scannen für: {$a}';
$string['ticketscannerhttpswarning'] = 'Die Kamera ist nur über eine sichere Verbindung (HTTPS) verfügbar. Das Scannen funktioniert hier nicht.';
$string['ticketscannerinvalid'] = 'Kein gültiges Ticket';
$string['ticketscannerlastscan'] = 'Letzter erfolgreicher Scan';
$string['ticketscannernext'] = 'Weiter';
$string['ticketscannernocamera'] = 'Auf diesem Gerät ist keine Kamera verfügbar.';
$string['ticketscannernodetector'] = 'Dieser Browser kann keine QR-Codes scannen. Verwenden Sie Chrome unter Android oder öffnen Sie den Prüf-Link direkt.';
$string['ticketscannerpermissiondenied'] = 'Kamerazugriff wurde verweigert. Bitte Kamerazugriff erlauben, um Tickets zu scannen.';
$string['ticketscanners'] = 'Zusätzliches Einlasspersonal';
$string['ticketscanners_help'] = 'Personen, die die Tickets dieser Buchungsoption am Einlass scannen dürfen, ohne die Fähigkeit „Eintrittstickets scannen“ zu haben. Sie können nur Personen auswählen, deren Profil Sie sehen dürfen; Personen, die Sie nicht sehen, bleiben beim Speichern in der Liste. Einlasspersonal muss im Kurs eingeschrieben sein, um den Scanner zu öffnen.';
$string['ticketscannerscanning'] = 'Kamera auf den QR-Code des Tickets richten …';
$string['ticketscannerstart'] = 'Scanner starten';
$string['ticketscannerstartprompt'] = 'Auf „Scanner starten“ tippen und Kamerazugriff erlauben.';
$string['ticketscannerstop'] = 'Scanner stoppen';
$string['ticketscannerstopped'] = 'Scanner gestoppt.';
$string['ticketscannerwrongoption'] = 'Dieses Ticket gehört zu einer anderen Veranstaltung: {$a}';
$string['ticketstatuscancelled'] = 'Storniert';
$string['ticketstatusvalid'] = 'Gültig';
$string['tickettemplatecreated'] = 'Die Beispiel-Ticketvorlage „{$a}“ wurde angelegt.';
$string['tickettemplatemissing'] = 'Das gewählte Ticket-Design existiert nicht mehr. Bitte wählen Sie ein anderes.';
$string['tickettemplatename'] = 'Buchungsticket';
$string['tickettitle'] = 'TICKET';
$string['ticketurl'] = 'Download-URL des Tickets';
$string['ticketvalid'] = 'Gültiges Ticket';
$string['ticketverifycancelled'] = 'Dieses Ticket wurde storniert und ist nicht mehr gültig.';
$string['ticketverifyheading'] = 'Eintrittsticket prüfen';
$string['ticketverifyidentityprompt'] = 'Prüfen Sie, ob das die Person vor Ihnen ist.';
$string['ticketverifynotfound'] = 'Zu diesem Code wurde kein gültiges Ticket gefunden.';
$string['ticketverifypersonalizedhint'] = 'Dies ist ein personalisiertes Ticket. Es gilt nur für die Person, für die es erstellt wurde, und kann nicht weitergegeben oder weiterverkauft werden.';
$string['ticketverifystafflogin'] = 'Melden Sie sich als Einlasspersonal an, um diese Person einzulassen.';
$string['ticketverifytransferablehint'] = 'Dieses Ticket ist nicht an eine bestimmte Person gebunden und darf weitergegeben werden.';
$string['ticketverifyurl'] = 'Prüf-URL des Tickets';
$string['ticketverifyvalid'] = 'Dieses Ticket ist gültig.';
$string['timeawarded'] = 'Verliehen am';
$string['timeawardedformat'] = '%d.%m.%Y';
$string['timebooked'] = 'Buchungszeit';
$string['timecreated'] = 'Erstellt';
$string['timefilter:bookingtime'] = 'Anmeldezeiten';
$string['timefilter:coursetime'] = 'Kurszeiten';
$string['timeintervalls'] = "Zeitintervalle";
$string['timeintervalls_desc'] = "Wenn angeschalten, kann bei Zeitauswahlfeldern die Zeit in 5 Minuten, anstelle von 1 Minuten Intervallen ausgewählt werden.";
$string['timemadevisible'] = 'Zeitpunkt der letzten Sichtbar-Schaltung';
$string['timemodified'] = 'Zuletzt bearbeitet';
$string['timerestrict'] = 'Buchungsoption auf diesen Zeitraum beschränken: Diese Option ist veraltet und sollte nicht mehr verwendet werden. Stattdessen verwenden Sie bitte die Optionen unter "Voraussetzungen", um die Buchungen für einen bestimmten Zeitraum zu beschränken.';
$string['timesent'] = 'Gesendet am';
$string['title'] = "Titel";
$string['titleprefix'] = 'Präfix';
$string['titleprefix_help'] = 'Fügen Sie ein Präfix hinzu, das vor dem Titel angezeigt wird, z.B. "BB42".';
$string['titlewithoutprefix'] = 'Titel ohne Präfix';
$string['to'] = 'bis';
$string['toomanytoshow'] = 'Zu viele gefunden...';
$string['toomuchusersbooked'] = 'Maximale Anzahl an Nutzer:innen, die Sie buchen können: {$a}';
$string['topic'] = "Thema";
$string['transefusers'] = 'Benutzer:innen übertragen';
$string['transfer'] = 'Umbuchen';
$string['transferallbookinginstances'] = 'Alle Buchungsinstanzen';
$string['transferbookinginstancefilter'] = 'Buchungsinstanz';
$string['transferbookinginstancefilter_help'] = 'Schränkt die Suche nach der Ziel-Buchungsoption auf eine Buchungsinstanz ein. Vorausgewählt ist die Buchungsinstanz der aktuellen Buchungsoption. Wählen Sie „Alle Buchungsinstanzen“, um in den Buchungsoptionen aller Buchungsinstanzen zu suchen.';
$string['transferconfirmlabel'] = 'Ich habe die obenstehenden Warnungen verstanden und möchte die ausgewählten Nutzer:innen trotzdem umbuchen.';
$string['transferconfirmrequired'] = 'Bitte bestätigen Sie, dass Sie trotz der obenstehenden Warnungen umbuchen möchten.';
$string['transferheading'] = 'Ausgewählte Nutzer:innen in die ausgewählte Buchungsoption umbuchen';
$string['transferhelp'] = 'Benutzer:innen, die die Aktivität nicht abgeschlossen haben, von der ausgewählten Option zu {$a} übertragen.';
$string['transferonlyfuture'] = 'Nur zukünftige Buchungsoptionen';
$string['transferonlyfutureglobal'] = '„Nur zukünftige Buchungsoptionen“ beim Umbuchen standardmäßig anhaken';
$string['transferonlyfutureglobal_desc'] = 'Wenn aktiv, ist das Kästchen „Nur zukünftige Buchungsoptionen“ im Dialog „Nutzer:innen umbuchen“ des Buchungs-Trackers standardmäßig angehakt, sodass die Suche nach der Ziel-Buchungsoption nur Buchungsoptionen vorschlägt, die noch nicht beendet sind (Optionen ohne Termine bleiben). Nutzer:innen können das Häkchen für eine einzelne Umbuchung entfernen, um in allen Buchungsoptionen zu suchen. Wenn inaktiv, ist das Kästchen standardmäßig nicht angehakt.';
$string['transferoptionsuccess'] = 'Die Buchungsoption und die registrierten Nutzer:innen wurden erfolgreich umgebucht';
$string['transferoptiontypedefault'] = 'Buchungsoption mit Terminen';
$string['transferproblem'] = 'Die folgenden Nutzer:innen konnten aufgrund einer limitierten Anzahl an Plätzen der Buchungsoption oder aufgrund individueller Limitierungen seitens des/der Nutzer/in nicht umgebucht werden: {$a}';
$string['transfersameoption'] = 'Bitte wählen Sie eine andere Buchungsoption als jene, in der die Nutzer:innen aktuell gebucht sind.';
$string['transfersuccess'] = 'Die Nutzer:innen wurden erfolgreich umgebucht';
$string['transfertargetnotallowed'] = 'Diese Buchungsoption ist storniert oder unsichtbar. Bitte wählen Sie eine andere Ziel-Buchungsoption.';
$string['transfertargetoption'] = 'Ziel-Buchungsoption';
$string['transfertargetoption_help'] = 'Suchen Sie die Buchungsoption, in die Sie die ausgewählten Nutzer:innen umbuchen möchten. Die Vorschläge zeigen den Titel der Buchungsoption (mit Präfix), die Options-ID und die Buchungsinstanz, zu der die Option gehört. Gesucht wird in der oben gewählten Buchungsinstanz; wählen Sie dort „Alle Buchungsinstanzen“, um in Optionen anderer Buchungsinstanzen umzubuchen. Mit „Nur zukünftige Buchungsoptionen“ werden bereits beendete Buchungsoptionen ausgeblendet (Optionen ohne Termine bleiben in der Liste). Stornierte und unsichtbare Buchungsoptionen werden nie vorgeschlagen; Buchungsoptionen, die nur mit direktem Link sichtbar sind, können gewählt werden.';
$string['transferusers'] = 'Nutzer:innen umbuchen';
$string['transferwarningcustomform'] = 'Mindestens eine:r der ausgewählten Nutzer:innen hat für die aktuelle Buchungsoption ein individuelles Formular ausgefüllt. Diese Formulardaten gehen beim Umbuchen verloren.';
$string['transferwarningheading'] = 'Bitte prüfen Sie Folgendes vor dem Umbuchen:';
$string['transferwarningprice'] = 'Die Ziel-Buchungsoption hat einen anderen Preis ({$a}). Durch das Umbuchen wird bereits Bezahltes nicht angepasst.';
$string['transferwarningtype'] = 'Die Ziel-Buchungsoption ist von einem anderen Typ (von „{$a->sourcetype}“ zu „{$a->targettype}“).';
$string['tuesday'] = 'Dienstag';
$string['turnoffmodals'] = "Keine Modale verwenden.";
$string['turnoffmodals_desc'] = "Für manche Schritte vor dem Buchen werden aktuell Modale verwendet. Diese Einstellung führt dazu, dass der ganze Prozess direkt in der Seite, ohne Modale, abläuft.
<b>Bitte beachten:</b> Wenn Sie die <b>Karten-Ansicht</b> von Booking verwenden, werden weiterhin Modale verwendet, Modale können <b>nur bei der Listen-Ansicht</b> ausgeschaltet werden.";
$string['turnoffwaitinglist'] = 'Warteliste global deaktivieren';
$string['turnoffwaitinglist_desc'] = 'Aktivieren Sie diese Einstellung, um die Warteliste auf der gesamten
 Plattform auszuschalten (z.B. weil Sie nur die Benachrichtigungsliste verwenden möchten). Eine Ausnahme sind Buchungsoptionen mit "Nur nach Bestätigung buchen": Eine Buchung, die bestätigt wurde, während die Buchungsoption ausgebucht war, wird weiterhin gebucht, sobald ein Platz frei ist.';
$string['turnoffwaitinglistaftercoursestart'] = 'Automatisches Nachrücken von der Warteliste ab Beginn der Buchungsoption deaktivieren.';
$string['turnoffwunderbytelogo'] = 'Wunderbyte Logo und Link nicht anzeigen';
$string['turnoffwunderbytelogo_desc'] = 'Wenn diese Einstellung aktiviert ist, werden das Wunderbyte Logo und der Link zur Wunderbyte-Website nicht angezeigt.';
$string['turnthisoninsettings'] = 'Aktivierung in globalen Einstellungen nötig';
$string['turnthisoninsettings_help'] = 'Noch nicht aktiviert. <a href="{$a}" target="_blank">Hier klicken, um diese Funktionalität in den globalen Einstellungen zu aktivieren</a>.';
$string['type'] = 'Typ';
$string['unconfirm'] = 'Lösche Bestätigung';
$string['unconfirmbooking'] = 'Lösche Bestätigung dieser Buchung';
$string['unconfirmbookinglong'] = 'Wollen Sie die Bestätigung dieser Buchung wirklich aufheben?';
$string['undocancelreason'] = "Möchten Sie wirklich die Stornierung dieser Buchungsoption rückgängig machen?";
$string['undocancelthisbookingoption'] = "Stornierung rückgängig machen";
$string['unenrolfromgroupofcurrentcourse'] = 'Beim Abmelden von der zugehörigen Buchungsoption auch aus der Gruppe abmelden?';
$string['unenroluserswithoutaccess'] = 'Abmelden von Nutzer:innen ohne Zugang';
$string['unenroluserswithoutaccess_desc'] = 'Melde Nutzer:innen automatisch ab, die keinen Zugang mehr zu einem Moodle-Kurs oder einer Buchungsaktivität haben.
<div class="text-danger">Achtung: Damit wird die Nachverfolgung womöglich erschwert. Nach Aktivierung dieses Häkchens wird einmalig systemweit überprüft,
ob es zu löschende Buchungen gibt. Das Löschen der Buchungen geschieht immer asynchron mit ca. 15 Minuten Verzögerung.
Wenn Sie also ein:e/n Nutzer:in irrtümlich ausschreiben, haben Sie noch einige Minuten Zeit, um dieses Häkchen zu entfernen und das automatische Löschen somit zu verhindern.</div>';
$string['unenroluserswithoutaccessareyousure'] = 'Möchten Sie wirklich "Abmelden von Nutzer:innen ohne Zugang" aktivieren?';
$string['unenroluserswithoutaccessareyousure_desc'] = 'Erst nach Aktivierung dieses Kontrollkästchens und Speichern können Sie die eigentliche Einstellung aktivieren.
Das Verhalten wird nur aktiviert, wenn beide Kontrollkästchen aktiviert sind.';
$string['unenroluserswithoutaccessheader_desc'] = 'Melde Nutzer:innen automatisch ab, die keinen Zugang mehr zu einem Moodle-Kurs oder einer Buchungsaktivität haben.
(<b>Achtung</b>: Dies kann zu unerwünschtem Verhalten führen. Nur aktivieren, wenn wirklich benötigt.)';
$string['units'] = 'UE';
$string['unitscourses'] = 'Kurse / UE';
$string['unitsunknown'] = 'Anzahl UE unbekannt';
$string['unlimitedcredits'] = 'Verwende keine Credits';
$string['unlimitedplaces'] = 'Unbegrenzt';
$string['unlinkallchildren'] = 'Verknüpfung von folgenden Buchungsoptionen löschen';
$string['unlinkchild'] = 'Verknüpfung mit Vorlage löschen';
$string['unsubscribe:alreadyunsubscribed'] = 'Sie sind bereits abgemeldet.';
$string['unsubscribe:confirmnotification'] = 'Möchten Sie sich wirklich von den E-Mail-Benachrichtigungen für "{$a}" abmelden?';
$string['unsubscribe:errorotheruser'] = 'Es ist nicht erlaubt, E-Mail-Abmeldungen für fremde Benutzer:innen durchzuführen!';
$string['unsubscribe:successnotificationlist'] = 'Sie wurden erfolgreich von den E-Mail-Benachrichtigungen für "{$a}" abgemeldet.';
$string['until'] = 'Bis';
$string['updatebooking'] = 'Update Buchung';
$string['updatedrecords'] = '{$a} Eintrag/Einträge aktualisiert.';
$string['upgrade:legacymailacknowledgementrequired'] = 'Sie verwenden noch veraltete E-Mail-Vorlagen, haben jedoch nicht bestätigt, dass Sie die bevorstehende Entfernung zur Kenntnis genommen haben. Bitte gehen Sie zu den <a href="{$a}">Booking-Plugin-Einstellungen</a>, aktivieren Sie die Bestätigungs-Checkbox und speichern Sie.';
$string['uploadheaderimages'] = 'Header-Bilder für Buchungsoptionen';
$string['usecompetencies'] = 'Kompetenzen verwenden';
$string['usecompetencies_desc'] = 'Buchungsoptionen können mit Kompetenzen versehen und entsprechend dieser Zuweisungen gruppiert angezeigt werden';
$string['useconfirmationworkflowheader'] = 'Bestätigungs-Workflow-Überschrift verwenden';
$string['useconfirmationworkflowheader_desc'] = 'Diese Option aktivieren, um die Überschrift für den Bestätigungs-Workflow im Buchungsoptionsformular anzuzeigen.';
$string['usecoursecategorytemplates'] = 'Verwende Vorlagen für neu zu erstellende Moodle-Kurse';
$string['usecoursecategorytemplates_desc'] = '';
$string['usedeputiesforconfirmation'] = 'Nutze Stellvertreter zur Bestätigung';
$string['usedeputiesforconfirmation_desc'] = 'Eine sehr spezifische Möglichkeit, die für Erweiterungen wie confirm_supervisor nützlich ist und Stellvertreter für die Bestätigung ermöglicht. Wenn Sie hier ein Feld auswählen und die Stellvertreterauswahl z. B. in [listtoapprove] aktivieren, werden die IDs der ausgewählten Benutzer in das ausgewählte Feld geschrieben.';
$string['usedinbooking'] = 'Das Löschen dieser Kategorie/n ist nicht möglich, da sie verwendet werden!';
$string['usedinbookinginstances'] = 'Die Vorlage wird in folgenden Buchungsinstanzen verwendet';
$string['uselegacymailtemplates'] = 'Weiterhin veraltete E-Mail-Vorlagen verwenden';
$string['uselegacymailtemplates_desc'] = 'Diese Funktion ist veraltet und wird in naher Zukunft entfernt. Wir empfehlen Ihnen dringend, Ihre Vorlagen und Einstellungen zu <a href="{$a}">Buchungs Regeln</a> zu migrieren.
<span class="text-danger"><b>Vorsicht:</b> Wenn Sie dieses Kästchen deaktivieren, werden Ihre E-Mail-Vorlagen in Ihren Buchungsinstanzen nicht mehr angezeigt und verwendet.</span>';
$string['usenonnativemailer'] = 'Einen nicht nativen Mailer anstelle des integrierten Moodle-Mailers verwenden';
$string['usenonnativemailer_desc'] = 'Wenn aktiviert, werden E-Mails mit Kalendereinladungen über einen nicht nativen Mailer anstelle des integrierten Moodle-Mailers gesendet, um sicherzustellen, dass die Empfänger die Schaltflächen „Annehmen/Ablehnen“ sehen. Das gilt nur für Buchungsoptionen mit einem einzigen Termin: Eine Besprechungsanfrage (mit Annehmen/Ablehnen) kann nur einen Termin enthalten, Optionen mit mehreren Terminen werden daher immer als normale E-Mail mit der iCal-Datei aller Termine versendet.';
$string['usenotificationlist'] = 'Verwende Benachrichtigungsliste';
$string['useonlyonefield'] = 'Kein weiteres Feld';
$string['useprice'] = 'Nur mit Preis buchbar';
$string['useprotoenablemorecertificateconditions'] = 'Sie benötigen Booking PRO, um weitere Zertifikatsbedingungen zu erstellen.
<a href="https://wunderbyte.at/kontakt" target="_blank">Kontaktieren Sie Wunderbyte</a>, wenn Sie eine Lizenz erwerben möchten.';
$string['useprotoenablemorerules'] = 'Sie benötigen Booking PRO, um weitere Regeln hinzu zu fügen.
<a href="https://wunderbyte.at/kontakt" target="_blank">Kontaktieren Sie Wunderbyte</a>, wenn Sie eine Lizenz erwerben möchten.';
$string['useraffectedbyevent'] = 'Vom Ereignis betroffene:r Nutzer:in';
$string['usercalendarentry'] = 'Sie haben <a href="{$a}">diese Option</a> gebucht.';
$string['usercalendarurl'] = "Nutzer:innen Kalender";
$string['usercreated'] = 'Erstellt von';
$string['userdownload'] = 'Nutzer:innenliste herunterladen';
$string['usergavereason'] = '{$a} gab folgenden Grund für die Stornierung an:';
$string['userid'] = 'Benutzer-ID';
$string['userinfofieldoff'] = 'Kein User-Profilfeld ausgewählt';
$string['userinfosasstring'] = '{$a->firstname} {$a->lastname} (ID:{$a->id})';
$string['userleave'] = 'Nutzer/in hat Buchung storniert (0 eingeben zum Ausschalten)';
$string['userleavemessage'] = 'Hallo {$a->participant},
Sie wurden erfolgreich von {$a->title} abgemeldet.
';
$string['userleavesubject'] = 'Sie wurden erfolgreich abgemeldet von: {$a->title}';
$string['usermodified'] = 'Zuletzt bearbeitet von';
$string['username'] = "Usernamen";
$string['usernameofbookingmanager'] = 'Buchungsverwalter/in auswählen';
$string['usernameofbookingmanager_help'] = 'Nutzername des/der Nutzer/in, der als Absender/in der Buchungsbestätigunsmitteilungen angeführt wird. Wenn die Option "Eine Kopie des Bestätigungsmail an Buchungsverwalter senden" aktiviert ist, wird die Kopie der Buchungsbestätigung an diese/n Nutzer/in gesendet.';
$string['userparameter_desc'] = "Benutze User Parameter.";
$string['userparametervalue'] = "User Parameter";
$string['userprofilefield'] = "Profilfeld";
$string['userprofilefieldoff'] = 'Nicht anzeigen';
$string['userrank'] = 'Reihenfolge';
$string['usersmatching'] = 'Gefundene Nutzer:innen';
$string['usersonlist'] = 'Nutzer:innen';
$string['userspecificcampaignwarning'] = "Wenn Sie ein unten ein Benutzerdefiniertes User Profilfeld auswählen, wird die Kampagne nur für jene Nutzer:innen wirksam, die in diesem Feld den angegebenen Wert haben (oder nicht haben).";
$string['userssuccessfullenrolled'] = 'Alle Nutzer:innen wurden erfolgreich eingeschrieben!';
$string['userssuccessfullybooked'] = 'Alle Nutzer:innen wurden erfolgreich in die andere Buchungsoption eingeschrieben.';
$string['userssuccessfullygetnewpresencestatus'] = 'Alle Benutzer:innen haben einen neuen Anwesenheitsstatus.';
$string['userssucesfullygetnewpresencestatus'] = 'Anwesenheitsstatus für ausgewählte Nutzer:innen erfolgreich aktualisiert';
$string['userstonotify'] = 'Benachrichtigungsliste';
$string['userwhotriggeredevent'] = 'Nutzer:in, die das Ereignis ausgelöst hat';
$string['usesqlfilteravailability'] = "Verwende SQL bei Einschränkungen der Verfügbarkeit";
$string['usesqlfilteravailability_desc'] = "Diese Einstellung aktiviert SQL-basierte Filter für Verfügbarkeitsbedingungen. Wenn aktiviert, werden Buchungsoptionen, die Verfügbarkeitsbedingungen nicht erfüllen, bereits auf Datenbankebene herausgefiltert, was die Performance verbessert. Bei sehr großen Tabellen kann das JSON-Parsen jedoch Overhead verursachen. Deaktivieren Sie diese Einstellung, wenn Sie Performance-Probleme bemerken oder wenn Sie die SQL-Filter nicht benötigen.";
$string['utilisation'] = 'Auslastung';
$string['viewallresponses'] = '{$a} Buchungen verwalten';
$string['viewconfirmationbooked'] = 'Ihre Buchung wurde registriert:
{bookingdetails}
<p>##########################################</p>
Buchungsstatus: {status} <br>
Teilnehmer:   {firstname} {lastname} <br>
Zurück zur Übersicht der Buchungsoptionen: {bookinglink} <br>
';
$string['viewconfirmationwaiting'] = 'Sie sind nun auf der Warteliste von:
{bookingdetails}
<p>##########################################</p>
Buchungsstatus: {status} <br>
Teilnehmer:   {firstname} {lastname} <br>
Zurück zur Übersicht der Buchungsoptionen: {bookinglink} <br>
';
$string['viewparam'] = 'Ansichtsart';
$string['viewparam:cards'] = 'Karten-Ansicht';
$string['viewparam:list'] = 'Listen-Ansicht';
$string['viewparam:listimgleft'] = 'Listen-Ansicht mit Bild links';
$string['viewparam:listimglefthalf'] = 'Listen-Ansicht mit Bild links über die Hälfte';
$string['viewparam:listimgright'] = 'Listen-Ansicht mit Bild rechts';
$string['visibilitystatus'] = 'Sichtbarkeitsstatus';
$string['visibleoptions'] = 'Sichtbare Buchungsoptionen';
$string['vuebookingstatsback'] = 'Zurück';
$string['vuebookingstatsbooked'] = 'Gebucht';
$string['vuebookingstatsbookingoptions'] = 'Buchungsoptionen';
$string['vuebookingstatscapability'] = 'Berechtigung';
$string['vuebookingstatsno'] = 'Nein';
$string['vuebookingstatsreserved'] = 'Reserviert';
$string['vuebookingstatsrestore'] = 'Zurücksetzen';
$string['vuebookingstatsrestoreconfirmation'] = 'Möchten Sie diese Konfiguration wirklich zurücksetzen?';
$string['vuebookingstatssave'] = 'Speichern';
$string['vuebookingstatsselectall'] = 'Alle auswählen';
$string['vuebookingstatswaiting'] = 'Warteliste';
$string['vuebookingstatsyes'] = 'Ja';
$string['vuecapabilityoptionscapconfig'] = 'Berechtigungskonfiguration';
$string['vuecapabilityoptionsnecessary'] = 'notwendig';
$string['vuecapabilityunsavedchanges'] = 'Es gibt ungespeicherte Änderungen';
$string['vuecapabilityunsavedcontinue'] = 'Möchten Sie diese Konfiguration wirklich zurücksetzen?';
$string['vueconfirmmodal'] = 'Sind Sie sicher, dass Sie zurückgehen möchten?';
$string['vuedashboardassignrole'] = 'Rollen zuweisen';
$string['vuedashboardchecked'] = 'Default Ausgewählt';
$string['vuedashboardcoursecount'] = 'Anzahl der Kurse';
$string['vuedashboardcreateoe'] = 'Neue OE erstellen';
$string['vuedashboardgotocategory'] = 'Zur Kategorie';
$string['vuedashboardname'] = 'Name';
$string['vuedashboardnewcourse'] = 'Neuen Kurs erstellen';
$string['vuedashboardpath'] = 'Pfad';
$string['vueheadingmodal'] = 'Bestätigung';
$string['vuenotfoundroutenotfound'] = 'Route nicht gefunden';
$string['vuenotfoundtryagain'] = 'Bitte versuchen Sie es später erneut';
$string['vuenotificationtextactionfail'] = 'Beim Speichern ist ein Fehler aufgetreten. Die Änderungen wurden nicht vorgenommen.';
$string['vuenotificationtextactionsuccess'] = 'Die Konfiguration wurde erfolgreich {$a}.';
$string['vuenotificationtextunsave'] = 'Es wurden keine ungespeicherten Änderungen erkannt.';
$string['vuenotificationtitleactionfail'] = 'Die Konfiguration wurde nicht erfolgreich {$a}';
$string['vuenotificationtitleactionsuccess'] = 'Die Konfiguration wurde erfolgreich {$a}';
$string['vuenotificationtitleunsave'] = 'Keine ungespeicherten Änderungen erkannt';
$string['waitforconfirmation'] = 'Buchen immer nur nach Bestätigung';
$string['waitforconfirmationonwaitinglist'] = 'Bestätigung nur bei Wartelistenplatz';
$string['waitforconfirmationselect'] = 'Buchen nach Bestätigung';
$string['waitinglist'] = 'Warteliste';
$string['waitinglistconfirmed'] = 'Wartelistenplatz bestätigt';
$string['waitinglistdeleted'] = 'Von der Warteliste gelöscht';
$string['waitinglistenoughmessage'] = 'Noch Wartelistenplätze verfügbar.';
$string['waitinglistfullmessage'] = 'Warteliste ist voll';
$string['waitinglistheader'] = 'Warteliste';
$string['waitinglistheader_desc'] = 'Hier können Sie Einstellungen zum Verhalten der Warteliste vornehmen.';
$string['waitinglistinfotexts'] = 'Anzeige der Platzverfügbarkeit für die Warteliste';
$string['waitinglistinfotextsinfo'] = 'Wählen Sie aus, wie die Platzverfügbarkeit für die Warteliste den Nutzer:innen angezeigt werden soll.';
$string['waitinglistlowmessage'] = 'Nur noch wenige Wartelistenplätze!';
$string['waitinglistlowpercentage'] = 'Warteliste: Prozentsatz für "Nur noch wenige Plätze verfügbar"-Nachricht';
$string['waitinglistlowpercentagedesc'] = 'Wenn die Anzahl verfügbarer Wartelistenplätze diesen Prozentsatz erreicht oder unter diesen Prozentsatz sinkt, wird eine Nachricht angezeigt, dass nur noch wenige Plätze verfügbar sind.';
$string['waitinglistplacesplacesleft'] = ' ({$a} freie Plätze auf der Warteliste)';
$string['waitinglistplacesplacesoneleft'] = ' (1 freier Platz auf der Warteliste)';
$string['waitinglistshowplaceonwaitinglist'] = 'Wartelistenplätze aktivieren';
$string['waitinglistshowplaceonwaitinglistinfo'] = 'Warteliste: Zeige den Platz der Nutzer:innen auf der Warteliste an.
Sie können die Reihenfolge der Nutzer:innen auf der Warteliste per Drag & Drop anpassen.';
$string['waitinglistsortonlyinoption'] = 'Warteliste nur in der Buchungsoption manuell sortieren';
$string['waitinglistsortonlyinoption_desc'] = 'Mit aktivierten Wartelistenplätzen können die Zeilen einer Warteliste per Drag & Drop in eine neue Reihenfolge gebracht werden. Im Buchungstracker einer Buchungsinstanz, eines Kurses oder der ganzen Website enthält eine Liste die Wartelisteneinträge mehrerer Buchungsoptionen, und eine neue Reihenfolge verändert dort die Plätze auf den Wartelisten der einzelnen Buchungsoptionen. Aktivieren Sie diese Einstellung, um das manuelle Sortieren nur im Buchungstracker einer einzelnen Buchungsoption zu erlauben.';
$string['waitinglistsortonlyinoptionerror'] = 'Die Warteliste kann nur in der Ansicht einer einzelnen Buchungsoption sortiert werden.';
$string['waitinglisttaken'] = 'Auf der Warteliste';
$string['waitinglistusers'] = 'Nutzer:innen auf der Warteliste';
$string['waitingplacesavailable'] = 'Verfügbare Wartelistenplätze:  {$a->overbookingavailable} von {$a->maxoverbooking}';
$string['waitingtext'] = 'Wartelistenbestätigung';
$string['waitingtextmessage'] = 'Sie sind nun auf der Warteliste von:
{$a->bookingdetails}
<p>##########################################</p>
Buchungsstatus: {$a->status}
Teilnehmer:   {$a->participant}
Zur Buchungsübersicht: {$a->bookinglink}
Hier geht\'s zum dazugehörigen Kurs: {$a->courselink}
';
$string['waitingtextsubject'] = 'Buchung auf Warteliste für {$a->title}';
$string['waitingtextsubjectbookingmanager'] = 'Wartelistenbuchung für {$a->title} von {$a->participant}';
$string['waitlistheartbeatheading'] = 'Wartelisten-Heartbeat';
$string['waitlistheartbeatheading_desc'] = 'Prüft Wartelisten regelmäßig erneut auf einen verlorenen Auslöser (z. B. einen abgestürzten Cron-Lauf) und repariert sie selbstständig.';
$string['waitlistheartbeatinterval'] = 'Intervall des Wartelisten-Heartbeats';
$string['waitlistheartbeatinterval_desc'] = 'Wie oft ins Stocken geratene Wartelisten erneut geprüft und selbstständig repariert werden. Läuft unabhängig von dieser Einstellung nie öfter als alle 5 Minuten.';
$string['waitlistrecycling'] = 'Warteliste nach vollständigem Durchlauf';
$string['waitlistrecycling_help'] = 'Wer ein Angebot verstreichen lässt, wird für weitere Angebote dieser Buchungsoption gesperrt. Diese Einstellung legt fest, was passiert, sobald alle, die noch auf der Warteliste stehen, auf diese Weise gesperrt sind: "Stopp" lässt sie dauerhaft gesperrt. "Erneut durchgehen" hebt diese Sperren auf und bietet ihnen erneut Plätze an (in ihrer ursprünglichen Reihenfolge), sobald dies das nächste Mal vom Wartelisten-Heartbeat-Task geprüft wird. "Nach vollständigem Durchlauf öffnen" lässt den frei gewordenen Platz für die direkte Buchung durch alle offen (ob auf der Warteliste oder nicht), außer für Personen, die ihr Angebot aktiv abgelehnt haben, bis jemand ihn tatsächlich bucht - danach funktioniert die Warteliste für alle, die sich später eintragen, wieder normal. "Bei Ablauf des Angebots von der Warteliste entfernen" wartet nicht auf einen vollständigen Durchlauf: Sobald das Angebot einer Person abläuft, wird sie von der Warteliste entfernt (einschließlich eines bereits in ihrem Warenkorb reservierten Artikels), ohne Stornobenachrichtigungen. Sie kann sich jederzeit erneut eintragen und reiht sich dann am Ende der Warteliste ein. Wer ein Angebot aktiv ablehnt, bleibt unabhängig von dieser Einstellung immer dauerhaft gesperrt.';
$string['waitlistrecyclingend'] = 'Stopp';
$string['waitlistrecyclingopen'] = 'Nach vollständigem Durchlauf öffnen';
$string['waitlistrecyclingrecycle'] = 'Erneut durchgehen';
$string['waitlistrecyclingremove'] = 'Bei Ablauf des Angebots von der Warteliste entfernen';
$string['waitspaceavailable'] = 'Wartelistenplätze verfügbar';
$string['warningcustomfieldsforbiddenshortname'] = 'Sie können die folgenden Kurzbezeichnungen für benutzerdefinierte Felder nicht verwenden: <b>{$a}</b>.
Bitte wählen Sie eine andere Kurzbezeichnung.';
$string['warningmissingcustomfields'] = 'Diese Buchungsaktivität verwendet benutzerdefinierte Felder, die auf dieser Moodle-Plattform nicht vorhanden sind.
Bevor diese Aktivität verwendet werden kann, müssen die benötigten Felder zuerst angelegt werden. Folgende benutzerdefinierte Buchungsfelder fehlen:';
$string['warningmissingcustomfieldscreate'] = 'Legen Sie die fehlenden Felder unter {$a} an.';
$string['warningonlyteachersofselectedinstances'] = 'Hinweis: Hier werden aktuell nur Trainer:innen angezeigt,
die Trainer:innen in einer der in der <a href="{$a}" target="_blank">globalen Einstellung "allteacherspagebookinginstances"</a>
ausgewählten Buchungsinstanzen sind.';
$string['wednesday'] = 'Mittwoch';
$string['week'] = "Woche";
$string['whatsnew'] = 'Was ist neu?';
$string['whichview'] = 'Standardansicht in der Buchungsoptionsübersicht';
$string['whichviewerror'] = 'Die Standardansicht muss auch in den Ansichten der Buchungsoptionsübersicht ausgewählt werden';
$string['withselected'] = 'Ausgewählte Nutzer:innen';
$string['wrongcompletedvalue'] = 'Falscher completed-Wert: {$a}. Der Wert muss entweder 0 oder 1 sein.';
$string['wrongdataallfields'] = 'Bitte alle Felder ausfüllen!';
$string['wrongdateformat'] = 'Falsches Datumsformat "{$a->format}" für den Wert "{$a->value}".';
$string['wrongfile'] = 'Falsche Datei. Bitte wählen Sie eine gültige Datei zum Importieren aus.';
$string['wronggroup'] = 'Ist das die falsche Gruppe?';
$string['wronggroup_help'] = 'Beim Duplizieren von Buchungsinstanzen kann es passieren, dass die falsche Gruppe mitdupliziert wird. Klicken Sie auf das Häkchen, um die Gruppe neu zu erstellen.';
$string['wronglabels'] = 'Die importierten Spaltennamen entsprechen nicht der Vorgabe. {$a} kann nicht importiert werden.';
$string['wrongpagenumberforprebookingpage'] = 'Die Seitenzahl für die Vorbuchungsseite ist ungültig.';
$string['wrongstructureofsearchparams'] = 'Die Struktur der Suchparameter ist ungültig.';
$string['xusersarebooked'] = '{$a} Nutzer:innen sind gebucht';
$string['yes'] = 'Ja';
$string['youareediting'] = 'Sie bearbeiten "<b>{$a}</b>".';
$string['youareusingconfig'] = 'Sie verwenden folgende Formular-Konfiguration: {$a}';
$string['yourplaceonwaitinglist'] = 'Sie sind auf Platz {$a} auf der Warteliste';
$string['yourselection'] = 'Ihre Auswahl';
$string['zoommeeting'] = 'Zoom-Meeting';
