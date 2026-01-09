<?php
defined('MOODLE_INTERNAL') || die();

class block_todays_zoom extends block_base {

    public function init() {
        $this->title = get_string('pluginname', 'block_todays_zoom');
    }

    public function get_content() {
        global $DB, $USER;

        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();
        $this->content->text = '';

        $now = time();

        // Today’s start and end (in server time)
        $start = strtotime('today 00:00:00');
        $end   = strtotime('tomorrow 00:00:00') - 1;

        // Fetch Zoom meetings scheduled today
        $sql = "
            SELECT z.id, z.name, z.course, z.start_time, z.duration
            FROM {zoom} z
            JOIN {course_modules} cm ON cm.instance = z.id
            JOIN {modules} m ON m.id = cm.module
            WHERE m.name = :modname
              AND z.start_time BETWEEN :start AND :end
            ORDER BY z.start_time ASC
        ";
        $params = [
            'modname' => 'zoom',
            'start' => $start,
            'end' => $end
        ];

        $zooms = $DB->get_records_sql($sql, $params);

        if (empty($zooms)) {
            $this->content->text = get_string('nozoom', 'block_todays_zoom');
            return $this->content;
        }

        $html = '';
        foreach ($zooms as $z) {
        // Timestamp in seconds is fine
        $timestamp = intval($z->start_time);
       

        // $unix_timestamp = $timestamp; // Example Unix timestamp for March 15, 2023 12:00:00 PM UTC

// Format the timestamp into a readable date and time
        $formatted_date = date('Y-m-d H:i:s A', $unix_timestamp);

        $cm = get_coursemodule_from_instance('zoom', $z->id, $z->course, false, IGNORE_MISSING);
        if (!$cm) {
            continue;
        }

        $joinurl = new moodle_url('/mod/zoom/launch.php', ['id' => $cm->id]);

        $html .= "<div class='todays-zoom-entry mb-2'>";
        $html .= "<div class='zoom-name font-weight-bold'>" . s($z->name) . "</div>";
        $html .= "<div class='zoom-meta small text-muted'>" . $formatted_date . "</div>";
        $html .= "<div><a class='btn btn-primary btn-sm mt-1' href='" . $joinurl . "'>";
        $html .= get_string('join', 'block_todays_zoom') . "</a></div>";
        $html .= "</div>";
    }


        $this->content->text = $html;
        return $this->content;
    }
}
