{{ ($row->available_to == '00:00:00') ? __('messages.common.n/a') : date('H:i', strtotime($row->available_to)) }}
