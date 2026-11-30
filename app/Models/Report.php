<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    public const SAMPLE_PREFIX = '[Sample]';

    public const SCHOOL_TERMS = [
        'q1' => 'Quarter 1',
        'q2' => 'Quarter 2',
        'q3' => 'Quarter 3',
        'q4' => 'Quarter 4',
        'mid_year' => 'Mid-Year Report',
        'year_end' => 'Year-End Report',
    ];

    // This stops the "Mass Assignment" error!
    protected $fillable = [
        'student_id',
        'teacher_id',
        'report_type',
        'report_date',
        'content',
        'image_path',
        'status',
        'revision_notes',
        'approved_by',
        'approved_at',
    ];

    public function isSample(): bool
    {
        return str_starts_with((string) $this->content, self::SAMPLE_PREFIX);
    }

    // Link the report to the Student
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    // Link the report to the Teacher
    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    // Link the report to the Approver (Admin)
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Link the report to its comments (Required for the comment thread to work)
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
