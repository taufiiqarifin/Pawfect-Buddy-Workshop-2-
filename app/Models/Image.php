<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Storage;

class Image extends Model
{
    use HasFactory;

    // Specify the database connection for this model (Eilya's database)
    protected $connection = 'reporting';

    protected $table = 'image';

    protected $fillable = [
        'image_path',
        'animalID',
        'reportID',
        'clinicID',
    ];

    /**
     * Append custom attributes to the model's array form
     */
    protected $appends = ['url'];

    /**
     * URL the browser uses for this image: /media/{path}, which streams the file
     * from the image store. Falls back to the bundled placeholder for a path
     * the app cannot serve (for example an old Cloudinary id with no extension).
     */
    public function getUrlAttribute()
    {
        return \App\Support\ImageStore::url($this->image_path) ?? '/images/placeholder-animal.png';
    }

    /**
     * CROSS-DATABASE: Relationship to Animal model (Shafiqah's database)
     * This is a logical relationship - no database-level foreign key
     */
    public function animal()
    {
        return $this->setConnection('animals')
            ->belongsTo(Animal::class, 'animalID', 'id');
    }

    /**
     * Relationship to Report model (same database - eilya)
     */
    public function report()
    {
        return $this->belongsTo(Report::class, 'reportID', 'id');
    }

    /**
     * CROSS-DATABASE: Relationship to Clinic model (Shafiqah's database)
     * This is a logical relationship - no database-level foreign key
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinicID', 'id');
    }
}
