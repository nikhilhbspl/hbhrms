@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6" x-data="meetingRegisterForm()">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-black text-slate-900 tracking-tight">Register Sales Meeting</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                    Meeting Register
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Log client meetings with live camera selfie verification, GPS location, and Minutes of Meeting (MOM).
            </p>
        </div>

        <a href="{{ route('meetings.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-xs transition-colors self-start sm:self-auto">
            <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Back to Meeting Records</span>
        </a>
    </div>

    @if ($errors->any())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4 text-rose-800">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-8.48 14.7A1.5 1.5 0 003.11 20.8h17.78a1.5 1.5 0 001.3-2.24l-8.48-14.7a1.5 1.5 0 00-2.42 0z" />
                </svg>
                <div class="text-xs space-y-1">
                    <p class="font-bold text-sm text-rose-900">Please fix the following before submitting:</p>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <form method="POST"
          action="{{ route('meetings.store') }}"
          @submit="handleSubmit($event)"
          class="space-y-6">
        @csrf
        <input type="hidden" name="submission_token" value="{{ old('submission_token', $submissionToken) }}">
        <input type="hidden" name="selfie_base64" x-model="selfieDataUrl">
        <input type="hidden" name="latitude" x-model="latitude">
        <input type="hidden" name="longitude" x-model="longitude">

        <!-- Auto-filled Employee Context (Read-only) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Employee &amp; Date Details</h2>
                    <p class="text-xs text-slate-500">Auto-populated from your active profile (read-only).</p>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 text-[11px] font-bold">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    Read-Only
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Employee Name</label>
                    <input type="text"
                           value="{{ $employee->full_name }} ({{ $employee->employee_code }})"
                           readonly
                           tabindex="-1"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-sm font-semibold cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Department</label>
                    <input type="text"
                           value="{{ $employee->department_name ?: 'Sales' }}@if($employee->company?->name) • {{ $employee->company->name }}@endif"
                           readonly
                           tabindex="-1"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-sm font-semibold cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">Meeting Date</label>
                    <input type="text"
                           value="{{ \Carbon\Carbon::parse($todayDate)->format('d M Y') }}"
                           readonly
                           tabindex="-1"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-700 text-sm font-semibold cursor-not-allowed">
                </div>
            </div>
        </div>

        <!-- Meeting Details & Live Capture Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- Left Column: Meeting Form Fields -->
            <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-5">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Meeting Information</h2>
                    <p class="text-xs text-slate-500">Enter client, schedule timing, subject, and discussion summary.</p>
                </div>

                <div>
                    <label for="client_name" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Client Name / Company Name <span class="text-rose-500">*</span>
                    </label>
                    <input id="client_name"
                           type="text"
                           name="client_name"
                           value="{{ old('client_name') }}"
                           required
                           maxlength="200"
                           placeholder="e.g., Acme Retail Pvt. Ltd. — Rajesh Sharma"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm text-slate-900 outline-none transition">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="from_hour" class="block text-xs font-bold text-slate-700 mb-1.5">
                            From Time <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="from_time" x-model="fromTime">
                        <div class="grid grid-cols-3 gap-1.5">
                            <select id="from_hour"
                                    x-model="fromHour"
                                    @change="syncTime('from')"
                                    required
                                    aria-label="From Hour"
                                    class="px-2.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm text-slate-900 bg-white outline-none transition">
                                <option value="">Hr</option>
                                @for ($h = 1; $h <= 12; $h++)
                                    <option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">
                                        {{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}
                                    </option>
                                @endfor
                            </select>

                            <select id="from_minute"
                                    x-model="fromMinute"
                                    @change="syncTime('from')"
                                    required
                                    aria-label="From Minute"
                                    class="px-2.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm text-slate-900 bg-white outline-none transition">
                                <option value="">Min</option>
                                @for ($m = 0; $m < 60; $m++)
                                    <option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">
                                        {{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}
                                    </option>
                                @endfor
                            </select>

                            <select id="from_period"
                                    x-model="fromPeriod"
                                    @change="syncTime('from')"
                                    required
                                    aria-label="From AM or PM"
                                    class="px-2.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm font-bold text-slate-900 bg-white outline-none transition">
                                <option value="AM">AM</option>
                                <option value="PM">PM</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="to_hour" class="block text-xs font-bold text-slate-700 mb-1.5">
                            To Time <span class="text-rose-500">*</span>
                        </label>
                        <input type="hidden" name="to_time" x-model="toTime">
                        <div class="grid grid-cols-3 gap-1.5">
                            <select id="to_hour"
                                    x-model="toHour"
                                    @change="syncTime('to')"
                                    required
                                    aria-label="To Hour"
                                    class="px-2.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm text-slate-900 bg-white outline-none transition">
                                <option value="">Hr</option>
                                @for ($h = 1; $h <= 12; $h++)
                                    <option value="{{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}">
                                        {{ str_pad((string) $h, 2, '0', STR_PAD_LEFT) }}
                                    </option>
                                @endfor
                            </select>

                            <select id="to_minute"
                                    x-model="toMinute"
                                    @change="syncTime('to')"
                                    required
                                    aria-label="To Minute"
                                    class="px-2.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm text-slate-900 bg-white outline-none transition">
                                <option value="">Min</option>
                                @for ($m = 0; $m < 60; $m++)
                                    <option value="{{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}">
                                        {{ str_pad((string) $m, 2, '0', STR_PAD_LEFT) }}
                                    </option>
                                @endfor
                            </select>

                            <select id="to_period"
                                    x-model="toPeriod"
                                    @change="syncTime('to')"
                                    required
                                    aria-label="To AM or PM"
                                    class="px-2.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm font-bold text-slate-900 bg-white outline-none transition">
                                <option value="AM">AM</option>
                                <option value="PM">PM</option>
                            </select>
                        </div>
                    </div>
                </div>

                <p x-show="timeError" x-text="timeError" class="text-xs font-semibold text-rose-600 -mt-2"></p>

                <div>
                    <label for="subject" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Meeting Subject <span class="text-rose-500">*</span>
                    </label>
                    <input id="subject"
                           type="text"
                           name="subject"
                           value="{{ old('subject') }}"
                           required
                           maxlength="255"
                           placeholder="e.g., Product Demo & Annual Contract Proposal"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm text-slate-900 outline-none transition">
                </div>

                <div>
                    <label for="minutes_of_meeting" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Minutes of Meeting (MOM) <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="minutes_of_meeting"
                              name="minutes_of_meeting"
                              rows="6"
                              required
                              maxlength="10000"
                              placeholder="Summarize key discussion points, client requirements, pricing/action items, and agreed follow-up dates..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 text-sm text-slate-900 outline-none transition">{{ old('minutes_of_meeting') }}</textarea>
                </div>
            </div>

            <!-- Right Column: Live Camera Selfie & Current GPS Location -->
            <div class="lg:col-span-5 space-y-6">

                <!-- Selfie Camera Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                                Selfie / Meeting Photo <span class="text-rose-500">*</span>
                            </h2>
                            <p class="text-xs text-slate-500">Capture a live camera selfie at the client location.</p>
                        </div>
                        <span x-show="selfieDataUrl"
                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                            Captured
                        </span>
                    </div>

                    <div class="relative rounded-2xl overflow-hidden bg-slate-900 aspect-4/3 flex items-center justify-center border border-slate-200">
                        <video x-ref="video"
                               x-show="cameraActive && !selfieDataUrl"
                               autoplay
                               playsinline
                               muted
                               class="w-full h-full object-cover scale-x-[-1]"></video>

                        <img x-show="selfieDataUrl"
                             :src="selfieDataUrl"
                             alt="Captured meeting selfie"
                             class="w-full h-full object-cover">

                        <div x-show="!cameraActive && !selfieDataUrl" class="p-6 text-center space-y-3">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-800 text-slate-300 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <p class="text-xs text-slate-300" x-text="cameraStatusMessage"></p>
                        </div>

                        <canvas x-ref="canvas" class="hidden"></canvas>
                    </div>

                    <div x-show="cameraError"
                         class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800 font-medium"
                         x-text="cameraError"></div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button"
                                x-show="!cameraActive && !selfieDataUrl"
                                @click="startCamera()"
                                class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition-colors cursor-pointer">
                            Enable Camera
                        </button>

                        <button type="button"
                                x-show="cameraActive && !selfieDataUrl"
                                @click="captureSelfie()"
                                class="flex-1 px-3.5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                            Capture Selfie
                        </button>

                        <button type="button"
                                x-show="selfieDataUrl"
                                @click="retakeSelfie()"
                                class="flex-1 px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition-colors cursor-pointer">
                            Retake Selfie
                        </button>
                    </div>
                </div>

                <!-- Current GPS Location Card -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                                Current Location (GPS) <span class="text-rose-500">*</span>
                            </h2>
                            <p class="text-xs text-slate-500">Automatically captured from your device GPS.</p>
                        </div>
                        <button type="button"
                                @click="fetchLocation()"
                                class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-bold transition-colors cursor-pointer">
                            Refresh GPS
                        </button>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 space-y-2 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-slate-500">Coordinates:</span>
                            <span class="font-mono font-bold text-slate-800"
                                  x-text="(latitude && longitude) ? (Number(latitude).toFixed(6) + ', ' + Number(longitude).toFixed(6)) : locationStatus"></span>
                        </div>

                        <div>
                            <label for="location_address" class="block font-semibold text-slate-500 mb-1">
                                Readable Address
                            </label>
                            <textarea id="location_address"
                                      name="location_address"
                                      rows="2"
                                      x-model="locationAddress"
                                      readonly
                                      placeholder="Resolving readable location address..."
                                      class="w-full px-3 py-2 rounded-lg bg-white border border-slate-200 text-xs text-slate-700 resize-none focus:outline-none"></textarea>
                        </div>
                    </div>

                    <div x-show="locationError"
                         class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800 font-medium"
                         x-text="locationError"></div>
                </div>

                <div x-show="clientValidationError"
                     class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700"
                     x-text="clientValidationError"></div>

                <button type="submit"
                        :disabled="submitting"
                        class="w-full py-3.5 px-5 rounded-2xl bg-blue-600 hover:bg-blue-700 disabled:bg-blue-400 text-white font-bold text-sm shadow-sm flex items-center justify-center gap-2 transition-colors cursor-pointer">
                    <svg x-show="submitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Submitting Meeting...' : 'Submit Meeting Registration'"></span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function meetingRegisterForm() {
    return {
        fromTime: @json(old('from_time', '')),
        toTime: @json(old('to_time', '')),
        fromHour: '',
        fromMinute: '',
        fromPeriod: 'AM',
        toHour: '',
        toMinute: '',
        toPeriod: 'AM',
        selfieDataUrl: @json(old('selfie_base64', '')),
        latitude: @json(old('latitude', '')),
        longitude: @json(old('longitude', '')),
        locationAddress: @json(old('location_address', '')),
        locationStatus: 'Detecting GPS location...',
        locationError: '',
        cameraActive: false,
        cameraStream: null,
        cameraError: '',
        cameraStatusMessage: 'Starting device camera...',
        clientValidationError: '',
        submitting: false,

        get timeError() {
            if (!this.fromTime || !this.toTime) {
                return '';
            }
            return this.toTime <= this.fromTime ? 'To Time must be later than From Time.' : '';
        },

        init() {
            this.hydrateTimeParts('from', this.fromTime);
            this.hydrateTimeParts('to', this.toTime);

            if (!this.selfieDataUrl) {
                this.startCamera();
            }
            if (!this.latitude || !this.longitude) {
                this.fetchLocation();
            } else {
                this.locationStatus = Number(this.latitude).toFixed(6) + ', ' + Number(this.longitude).toFixed(6);
            }
        },

        async startCamera() {
            this.cameraError = '';
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.cameraStatusMessage = 'Camera unavailable in this browser.';
                this.cameraError = 'Device camera API is unavailable. Please use a supported browser over HTTPS or localhost.';
                return;
            }

            try {
                this.stopCamera();
                this.cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 960 }, height: { ideal: 720 } },
                    audio: false
                });
                const video = this.$refs.video;
                video.srcObject = this.cameraStream;
                this.cameraActive = true;
            } catch (err) {
                this.cameraActive = false;
                this.cameraStatusMessage = 'Camera permission denied or camera not found.';
                this.cameraError = 'Unable to access camera (' + (err && err.message ? err.message : 'Permission denied') + '). Allow camera access and click Enable Camera.';
            }
        },

        stopCamera() {
            if (this.cameraStream) {
                this.cameraStream.getTracks().forEach(track => track.stop());
                this.cameraStream = null;
            }
            this.cameraActive = false;
        },

        captureSelfie() {
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            if (!video || !video.videoWidth || !video.videoHeight) {
                this.cameraError = 'Camera video feed is still loading. Please wait a second and try again.';
                return;
            }

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.translate(canvas.width, 0);
            ctx.scale(-1, 1);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            this.selfieDataUrl = canvas.toDataURL('image/jpeg', 0.85);
            this.cameraError = '';
            this.stopCamera();
        },

        retakeSelfie() {
            this.selfieDataUrl = '';
            this.startCamera();
        },

        fetchLocation() {
            this.locationError = '';
            this.locationStatus = 'Detecting GPS location...';

            if (!navigator.geolocation) {
                this.locationStatus = 'Unavailable';
                this.locationError = 'Geolocation is not supported by this browser.';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    this.latitude = String(lat);
                    this.longitude = String(lng);
                    this.locationStatus = lat.toFixed(6) + ', ' + lng.toFixed(6);
                    this.locationAddress = 'GPS Coordinates: ' + lat.toFixed(6) + ', ' + lng.toFixed(6);
                    await this.reverseGeocode(lat, lng);
                },
                (err) => {
                    this.locationStatus = 'Location permission needed';
                    if (err && err.code === 1) {
                        this.locationError = 'Location permission was denied. Please enable GPS permission in your browser settings and click Refresh GPS.';
                    } else if (err && err.code === 2) {
                        this.locationError = 'GPS position is currently unavailable on this device. Move to an open area or click Refresh GPS.';
                    } else {
                        this.locationError = 'Location request timed out. Please click Refresh GPS to try again.';
                    }
                },
                { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
            );
        },

        async reverseGeocode(lat, lng) {
            const controller = new AbortController();
            const timeoutId = setTimeout(() => controller.abort(), 5000);

            try {
                const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng);
                const response = await fetch(url, {
                    signal: controller.signal,
                    headers: { 'Accept': 'application/json' }
                });
                if (response.ok) {
                    const data = await response.json();
                    if (data && data.display_name) {
                        this.locationAddress = data.display_name;
                    }
                }
            } catch (_) {
                // Keep coordinate string fallback cleanly when offline or rate-limited
            } finally {
                clearTimeout(timeoutId);
            }
        },

        hydrateTimeParts(prefix, value) {
            if (!value || !/^\d{2}:\d{2}/.test(value)) {
                return;
            }
            const [rawHour, rawMinute] = value.slice(0, 5).split(':');
            const hour24 = parseInt(rawHour, 10);
            const period = hour24 >= 12 ? 'PM' : 'AM';
            const hour12 = (hour24 % 12) || 12;

            this[prefix + 'Hour'] = String(hour12).padStart(2, '0');
            this[prefix + 'Minute'] = rawMinute;
            this[prefix + 'Period'] = period;
        },

        syncTime(prefix) {
            const hourStr = this[prefix + 'Hour'];
            const minuteStr = this[prefix + 'Minute'];
            const period = this[prefix + 'Period'] || 'AM';

            if (!hourStr || minuteStr === '') {
                this[prefix + 'Time'] = '';
                return;
            }

            let hour24 = parseInt(hourStr, 10);
            if (period === 'AM') {
                hour24 = hour24 === 12 ? 0 : hour24;
            } else {
                hour24 = hour24 === 12 ? 12 : hour24 + 12;
            }

            this[prefix + 'Time'] = String(hour24).padStart(2, '0') + ':' + minuteStr;
        },

        handleSubmit(event) {
            this.clientValidationError = '';
            this.syncTime('from');
            this.syncTime('to');

            if (!this.fromTime || !this.toTime) {
                event.preventDefault();
                this.clientValidationError = 'Please select both From Time and To Time in AM/PM format.';
                return;
            }

            if (this.timeError) {
                event.preventDefault();
                this.clientValidationError = this.timeError;
                return;
            }

            if (!this.selfieDataUrl) {
                event.preventDefault();
                this.clientValidationError = 'Please capture a live selfie using the camera before submitting.';
                return;
            }

            if (!this.latitude || !this.longitude) {
                event.preventDefault();
                this.clientValidationError = 'GPS coordinates are required. Please allow location access and click Refresh GPS.';
                return;
            }

            if (this.submitting) {
                event.preventDefault();
                return;
            }

            this.submitting = true;
        }
    };
}
</script>
@endsection
