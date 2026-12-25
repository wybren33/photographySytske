<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'content', 'password'];

    protected $hidden = ['password'];

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /** De eerste foto van de collectie, als omslag in het overzicht. */
    public function cover()
    {
        return $this->hasOne(Product::class)->ofMany(['position' => 'min', 'id' => 'min']);
    }

    /**
     * Heeft deze bezoeker het huidige wachtwoord van de collectie ingevuld?
     * Een collectie zonder wachtwoord blijft voor iedereen dicht.
     */
    public function isUnlocked(): bool
    {
        $granted = session($this->accessKey());

        return $this->password && is_string($granted) && hash_equals($this->accessToken(), $granted);
    }

    public function unlock(): void
    {
        session([$this->accessKey() => $this->accessToken()]);
    }

    private function accessKey(): string
    {
        return 'page_access_'.$this->id;
    }

    /**
     * Hangt af van het opgeslagen wachtwoord, zodat een nieuw wachtwoord alle
     * eerder gegeven toegang intrekt.
     */
    private function accessToken(): string
    {
        return hash_hmac('sha256', $this->id.'|'.$this->password, config('app.key'));
    }
}
