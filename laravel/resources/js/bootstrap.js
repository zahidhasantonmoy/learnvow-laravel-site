import Alpine from 'alpinejs';

// Alpine is bundled inside Livewire's runtime, which the public layout no longer injects:
// nothing outside Filament renders a Livewire component, so every public page was paying
// ~610 KB of JS for a framework it never used. Alpine on its own is a fraction of that and
// is all the public pages need (mobile menu, FAQ accordions, the vocabulary quiz).
//
// A page that does opt into Livewire (`@extends('layouts.app', ['livewire' => true])`)
// gets Alpine from Livewire itself, so guard against starting a second copy.
if (!window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}
