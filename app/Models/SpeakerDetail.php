<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpeakerDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'registration_id',
        'speaker_category',
        'topic_selection_id',
        'topic_title',
        'topic_description',
        'slot_allotted_option_id',
        'session_duration_id',
        'panel_role_id',
        'travel_mode_id',
        'travel_confirmation_status',
        'travel_details',
        'accommodation_required',
        'accommodation_confirmation_status',
        'room_number',
        'local_conveyance_required',
        'pickup_drop_details',
        'additional_information',
    ];

    protected $casts = [
        'accommodation_required' => 'boolean',
        'local_conveyance_required' => 'boolean',
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function topicSelection()
    {
        return $this->belongsTo(TopicSelection::class);
    }

    public function slotAllottedOption()
    {
        return $this->belongsTo(SlotAllottedOption::class);
    }

    public function sessionDuration()
    {
        return $this->belongsTo(SessionDuration::class);
    }

    public function panelRole()
    {
        return $this->belongsTo(PanelRole::class);
    }

    public function travelMode()
    {
        return $this->belongsTo(TravelMode::class);
    }
}
