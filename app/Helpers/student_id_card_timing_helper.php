<?php

if (!function_exists('id_card_timing_defaults')) {
    /** @return array{fh:int,fm:int,fa:string,th:int,tm:int,ta:string} */
    function id_card_timing_defaults(): array
    {
        return ['fh' => 9, 'fm' => 0, 'fa' => 'AM', 'th' => 5, 'tm' => 0, 'ta' => 'PM'];
    }
}

if (!function_exists('id_card_timing_parse')) {
    /**
     * Parse stored timing string into hour/minute/AMPM parts for form controls.
     *
     * @return array{fh:int,fm:int,fa:string,th:int,tm:int,ta:string}
     */
    function id_card_timing_parse(?string $raw): array
    {
        $d = id_card_timing_defaults();
        $raw = trim((string)$raw);
        if ($raw === '') {
            return $d;
        }
        if (preg_match(
            '/(\d{1,2})\s*:\s*(\d{2})\s*(AM|PM)\s*[-–—]\s*(\d{1,2})\s*:\s*(\d{2})\s*(AM|PM)/iu',
            $raw,
            $m
        )) {
            $fh = (int)$m[1];
            $fm = (int)$m[2];
            $fa = strtoupper($m[3]) === 'PM' ? 'PM' : 'AM';
            $th = (int)$m[4];
            $tm = (int)$m[5];
            $ta = strtoupper($m[6]) === 'PM' ? 'PM' : 'AM';
            if ($fh >= 1 && $fh <= 12 && $fm >= 0 && $fm <= 59 && $th >= 1 && $th <= 12 && $tm >= 0 && $tm <= 59) {
                return ['fh' => $fh, 'fm' => $fm, 'fa' => $fa, 'th' => $th, 'tm' => $tm, 'ta' => $ta];
            }
        }
        return $d;
    }
}

if (!function_exists('id_card_timing_request_has_all_parts')) {
    function id_card_timing_request_has_all_parts(array $arr): bool
    {
        foreach (['time_from_h', 'time_from_m', 'time_from_ampm', 'time_to_h', 'time_to_m', 'time_to_ampm'] as $k) {
            if (!isset($arr[$k]) || $arr[$k] === '' || $arr[$k] === null) {
                return false;
            }
        }
        return true;
    }
}

if (!function_exists('id_card_timing_build_from_parts')) {
    function id_card_timing_build_from_parts(int $fh, int $fm, string $fa, int $th, int $tm, string $ta): string
    {
        $fa = strtoupper($fa) === 'PM' ? 'PM' : 'AM';
        $ta = strtoupper($ta) === 'PM' ? 'PM' : 'AM';
        $fh = max(1, min(12, $fh));
        $th = max(1, min(12, $th));
        $fm = max(0, min(59, $fm));
        $tm = max(0, min(59, $tm));
        return sprintf('%d:%02d %s – %d:%02d %s', $fh, $fm, $fa, $th, $tm, $ta);
    }
}

if (!function_exists('id_card_timing_build_from_request')) {
    function id_card_timing_build_from_request(array $arr): string
    {
        if (!id_card_timing_request_has_all_parts($arr)) {
            return '';
        }
        return id_card_timing_build_from_parts(
            (int)$arr['time_from_h'],
            (int)$arr['time_from_m'],
            (string)$arr['time_from_ampm'],
            (int)$arr['time_to_h'],
            (int)$arr['time_to_m'],
            (string)$arr['time_to_ampm']
        );
    }
}

if (!function_exists('id_card_timing_from_save_post')) {
    /**
     * Read timing from POST fields prefixed with save_ (Save to DB form).
     */
    function id_card_timing_from_save_post(array $post): string
    {
        $arr = [
            'time_from_h' => $post['save_time_from_h'] ?? '',
            'time_from_m' => $post['save_time_from_m'] ?? '',
            'time_from_ampm' => $post['save_time_from_ampm'] ?? '',
            'time_to_h' => $post['save_time_to_h'] ?? '',
            'time_to_m' => $post['save_time_to_m'] ?? '',
            'time_to_ampm' => $post['save_time_to_ampm'] ?? '',
        ];
        return id_card_timing_build_from_request($arr);
    }
}
