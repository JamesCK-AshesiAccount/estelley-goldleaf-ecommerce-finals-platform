<?php
declare(strict_types=1);
namespace App\Services;

// I used AI explanations and suggestions to help with this part: public service explanations. These describe proposed scope, not clinical guarantees.
final class CareGuide
{
    public const SERVICES = [
        'elderly-care'=>['name'=>'Elderly care','intro'=>'Support that makes room for the life they know.','summary'=>'Practical help, companionship and familiar routines at home.','suitable'=>'For an older person who would welcome everyday support, or a family arranging help around existing routines.','scope'=>['Companionship and wellbeing check-ins','Help planning everyday routines','Practical arrangements with a family or authorised contact'],'boundary'=>'This is not a substitute for clinical assessment. Nursing tasks, medication administration and continuous supervision must be assessed and agreed separately.','crop'=>'366 710 270 175'],
        'home-nursing'=>['name'=>'Home nursing','intro'=>'A nursing visit, thoughtfully arranged.','summary'=>'Request a routine home nursing visit and agree the professional scope before booking.','suitable'=>'For someone arranging a planned nursing visit at home, subject to professional suitability and availability.','scope'=>['A preferred visit date and time','Review of the requested nursing arrangements','An agreed proposal before acceptance and payment'],'boundary'=>'Do not use this website for emergency care. Procedures, medicines, consumables and specialist equipment are not automatically included in the indicative visit price.','crop'=>'653 710 269 175'],
        'medical-coordination'=>['name'=>'Medical coordination','intro'=>'A little help bringing the arrangements together.','summary'=>'Help organising consultations, appointments and the practical steps around care.','suitable'=>'For families managing several appointments or arranging care from another location.','scope'=>['Appointment and facility preferences','Planning practical coordination requirements','Agreement on the tasks and price before payment'],'boundary'=>'Coordination does not provide a diagnosis, prescribe treatment or guarantee access to a particular doctor. External consultation charges require separate agreement.','crop'=>'939 710 266 175'],
        'appointment-accompaniment'=>['name'=>'Medical accompaniment','intro'=>'Someone alongside you, from arrival to the next step.','summary'=>'Practical support for attending a hospital or clinic appointment.','suitable'=>'For a person who would like company and practical help attending an appointment, or a relative arranging support.','scope'=>['Facility, meeting point and preferred time','Review of the appointment arrangements','An agreed accompaniment proposal'],'boundary'=>'Transport, clinical treatment, appointment fees and access to private medical information are not automatically included. Permission and any additional arrangements must be agreed.','crop'=>'1219 710 270 175'],
    ];
    public static function recommendation(string $need): ?string
    {
        return match($need) { 'nursing'=>'home-nursing','daily'=>'elderly-care','organising'=>'medical-coordination','appointment'=>'appointment-accompaniment',default=>null };
    }
}
