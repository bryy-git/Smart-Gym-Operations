@extends('layouts.admin')

@section('title', 'RFID device setup')

@section('content')
<x-record-page title="RFID device setup" description="Set the Wi-Fi network on the ESP32 using a USB cable.">
    <x-slot:actions>
        <a class="record-directory-button" href="{{ route('admin.settings.gym-information.edit') }}">Gym information</a>
    </x-slot:actions>
    <section class="record-directory-panel" aria-labelledby="rfid-wifi">
        <div class="record-directory-toolbar">
            <div class="record-directory-list-heading"><h2 id="rfid-wifi">Wi-Fi settings</h2></div>
        </div>
        <div class="record-directory-entry" data-rfid-wifi-setup data-attendance-endpoint="{{ $attendanceEndpoint }}">
            <p>The ESP32 keeps its Wi-Fi settings after you sign out or restart it. Use this form when you need to change networks or passwords.</p>
            <p data-rfid-last-network hidden>Last Wi-Fi saved from this browser <strong data-rfid-last-ssid></strong></p>
            <p>Open this page on localhost or HTTPS in a desktop browser that supports Web Serial. Connect the ESP32 by USB, close the PlatformIO Monitor, and enter the name of a 2.4 GHz network.</p>
            <div class="record-directory-fields">
                <label>Wi-Fi name (SSID)
                    <input id="rfid-wifi-ssid" type="text" maxlength="32" required autocomplete="off" spellcheck="false">
                </label>
                <label>Wi-Fi password
                    <input id="rfid-wifi-password" type="password" maxlength="64" autocomplete="new-password" aria-describedby="rfid-wifi-help">
                </label>
            </div>
            <p id="rfid-wifi-help">Leave the password blank for an open network. The ESP32 saves the settings after it connects to Wi-Fi and verifies the attendance server.</p>
            <div class="record-directory-actions">
                <button class="record-directory-button record-directory-primary" type="button" data-save-rfid-wifi>Save Wi-Fi to ESP32</button>
            </div>
            <p role="status" data-rfid-wifi-status></p>
        </div>
    </section>
</x-record-page>
@endsection
