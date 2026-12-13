<?php
declare(strict_types=1);
namespace App\Services;

// I used AI explanations and suggestions to help with this part: form questions. Ask about logistics, never medical history.
final class CareFormProfile
{
    public static function forSlug(string $slug): array
    {
        $fields=match ($slug) {
            'elderly-care' => ['booking_for'=>'Who are you arranging care for?', 'patient_age'=>'Age of the person receiving care (years)', 'living_status'=>'Living arrangements', 'support_focus'=>'Main support requested', 'visit_window'=>'Preferred visit time', 'care_routine'=>'Routine preferences or other practical arrangements', 'home_access'=>'Home access arrangements'],
            'home-nursing' => ['booking_for'=>'Who are you arranging care for?', 'patient_age'=>'Age of the person receiving care (years)', 'living_status'=>'Living arrangements', 'visit_window'=>'Preferred nursing visit time', 'onsite_contact'=>'Who can welcome the nurse?', 'visit_access'=>'Visit access arrangements'],
            'medical-coordination' => ['coordination_goal'=>'Appointment or coordination goal', 'preferred_facility'=>'Preferred healthcare facility'],
            'appointment-accompaniment' => ['appointment_facility'=>'Appointment facility', 'meeting_point'=>'Meeting / collection point', 'appointment_time'=>'Preferred appointment time'],
            default => [],
        };
        return array_merge(['booking_for'=>'Who are we caring for?', 'recipient_name'=>'Name of the person receiving care'], $fields);
    }

    public static function options(string $field): array
    {
        if (in_array($field, ['visit_window','appointment_time'], true)) {
            $times=[];
            for ($minutes=360; $minutes<=1080; $minutes+=30) {
                $hour=intdiv($minutes,60); $minute=$minutes%60;
                $times[sprintf('%02d:%02d',$hour,$minute)]=sprintf('%d:%02d %s',($hour%12)?:12,$minute,$hour<12?'am':'pm');
            }
            return $times;
        }
        return match ($field) {
            'booking_for'=>['self'=>'Myself','parent'=>'A parent','spouse'=>'My spouse / partner','relative'=>'Another relative','client'=>'A person I represent'],
            'living_status'=>['alone'=>'Living alone','couple'=>'Living as a couple (spouse / partner)','family'=>'Living with family','caregiver'=>'Living with a caregiver','shared'=>'Other shared living arrangement','undisclosed'=>'Prefer not to say'],
            'support_focus'=>['companionship'=>'Companionship and wellbeing check-ins','daily_routine'=>'Support with daily routines','family_respite'=>'Support while family caregivers take a break','coordination'=>'Help organising care arrangements','discuss'=>'I would like guidance on suitable support'],
            'onsite_contact'=>['self'=>'The person receiving care','family'=>'A family member','caregiver'=>'An existing caregiver','representative'=>'Another authorised contact','arrange'=>'Access arrangements still need to be agreed'],
            default=>[],
        };
    }

    public static function valid(string $field, string $value): bool
    {
        if ($value==='') return true;
        if ($field==='patient_age') return preg_match('/^(0|[1-9][0-9]{0,2})$/D',$value)===1 && (int)$value<=120;
        $options=self::options($field);
        return !$options || array_key_exists($value,$options);
    }
}
