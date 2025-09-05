{{-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css"> --}}
<style>
    .message {
        padding: 10px;
        border-radius: 8px;
        margin-bottom: 8px;
        word-wrap: break-word;
        /* display: flex; */
        flex-direction: column;
        align-items: flex-end;
        /* text-align: right; */
    }

    .username {
        font-weight: bold;
        display: block;
        margin-bottom: 5px;
    }

    .message-right {
        background-color: #fce4ec;
        color: #880e4f;
        align-self: flex-end;
        text-align: left;
        border-right: 4px solid #880e4f;
        padding: 10px 15px;
        border-radius: 10px;
        word-wrap: break-word;
        margin: 5px 0;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
    }

    .user-color-1 {
        background-color: #e3f2fd;
        color: #0d47a1;
        border-left: 4px solid #0d47a1;
    }

    .user-color-2 {
        background-color: #fce4ec;
        color: #880e4f;
        border-left: 4px solid #880e4f;
    }

    .user-color-3 {
        background-color: #e8f5e9;
        color: #1b5e20;
        border-left: 4px solid #1b5e20;
    }

    .user-color-4 {
        background-color: #fff3e0;
        color: #e65100;
        border-left: 4px solid #e65100;
    }

    .bot-response {
        background-color: #ede7f6;
        color: #4a148c;
        border-left: 4px solid #4a148c;
        align-self: flex-start;
    }

    .message-text {
        display: block;
        text-align: left;
        word-wrap: break-word;
    }
</style>
</style>
{{-- @if ($messages->isNotEmpty())
    @foreach ($messages as $message)
        <div class="message @if ($loop->index % 2 == 0) message-left @else message-right @endif">
            <strong class="username">{{ $message->full_name }}</strong>
            <div class="message-text">{{ $message->message ?? $message->receiver_message }}</div>
        </div>
    @endforeach
@else
    <p>No messages found.</p>
@endif --}}

@php
    use Carbon\Carbon;
    use Illuminate\Support\Str;
    $userColors = [];
    $colorClasses = ['user-color-1', 'user-color-2', 'user-color-3', 'user-color-4'];
    $lastUser = null;
@endphp

{{-- @if ($messages->isNotEmpty())
    @foreach ($messages as $index => $message)
        @php
            if (!isset($userColors[$message->full_name])) {
                $userColors[$message->full_name] = $colorClasses[count($userColors) % count($colorClasses)];
            }
            $userClass = $userColors[$message->full_name];
            $formattedDateTime = Carbon::parse($message->created_at)->format('d M Y, h:i A');
        @endphp
        <div class="message {{ $userClass }}">
            <strong class="username">{{ $message->full_name }}
                <span class="timestamp">({{ $formattedDateTime }})</span></strong>
            <div class="message-text">{!! nl2br(e($message->message ?? $message->receiver_message)) !!}</div>
            @if (!empty($message->image))
                @php
                    $image = $message->image;
                    $imagePath = '';

                    if (Str::startsWith($image, 'balance_')) {
                        $imagePath = 'assets/upload/balance/images/' . $image;
                    } elseif (Str::startsWith($image, 'cron_image_')) {
                        $imagePath = 'assets/upload/cron_images/' . $image;
                    } else {
                        $imagePath = 'assets/upload/webhook/images/' . $image;
                    }
                @endphp

                <a href="{{ asset($imagePath) }}" download>
                    <img src="{{ asset($imagePath) }}" alt="image" class="click-zoom-image normal-image"
                        style="max-width: 250px; border-radius: 10px; margin-top: 10px;">
                </a>
            @endif
            @if (isset($message->file))
                @php
                    $fileExtension = pathinfo($message->file, PATHINFO_EXTENSION);
                    $filePath = asset('assets/upload/webhook/files/' . $message->file);
                @endphp
                <div class="message-file" style="margin-top: 10px;">
                    @if (in_array($fileExtension, ['mp3', 'wav', 'ogg']))
                        <audio controls>
                            <source src="{{ $filePath }}" type="audio/{{ $fileExtension }}">
                            Your browser does not support the audio element.
                        </audio>
                    @elseif (in_array($fileExtension, ['mp4', 'webm']))
                        <video width="250" controls>
                            <source src="{{ $filePath }}" type="video/{{ $fileExtension }}">
                            Your browser does not support the video tag.
                        </video>
                    @else
                        <a href="{{ $filePath }}" download>
                            <i class="fas fa-file fa-2x text-primary" title="Download File"></i>
                            <strong style="margin-left: 10px;">{{ $message->file }}</strong>
                        </a>
                    @endif
                </div>
            @endif
        </div>
        @php $lastUser = $message->full_name; @endphp
    @endforeach
@else
    <p>No messages found.</p>
@endif --}}

@if ($messages->isNotEmpty())
    @foreach ($messages as $index => $message)
        @php
            if (!isset($userColors[$message->full_name])) {
                $userColors[$message->full_name] = $colorClasses[count($userColors) % count($colorClasses)];
            }
            $userClass = $userColors[$message->full_name];
            $formattedDateTime = Carbon::parse($message->created_at)->format('d M Y, h:i A');
        @endphp

        {{-- Display text message if it exists --}}
        @if (!empty($message->message) || !empty($message->receiver_message))
            <div class="message {{ $userClass }}">
                <strong class="username">{{ $message->full_name }}
                    <span class="timestamp">({{ $formattedDateTime }})</span></strong>
                <div class="message-text">{!! nl2br(e($message->message ?? $message->receiver_message)) !!}</div>
            </div>
        @endif

        {{-- original code --}}
        @if (!empty($message->image))
            @php
                // \Log::info('Processing image for message', [
                //     'message_id' => $message->id ?? 'unknown',
                //     'image' => $message->image,
                // ]);
                $image = $message->image;
                $basePath = '';

                if (Str::startsWith($image, 'balance_') || Str::startsWith($image, 'group_balance_')) {
                    $basePath = 'assets/upload/balance/images/';
                } elseif (Str::startsWith($image, 'cron_image_')) {
                    $basePath = 'assets/upload/cron_images/';
                } else {
                    $basePath = 'assets/upload/webhook/images/';
                }

                $absImagePath = public_path($basePath . $image);
                $imageExists = file_exists($absImagePath);

                // \Log::info('Image paths', [
                //     'basePath' => $basePath,
                //     'absImagePath' => $absImagePath,
                //     'exists' => $imageExists,
                // ]);
                $imagePath = asset($basePath . $image);
            @endphp

            {{-- @if (!empty($imagePath))
                <div class="message {{ $userClass }}">
                    <strong class="username">{{ $message->full_name }}
                        <span class="timestamp">({{ $formattedDateTime }})</span></strong>
                    <div class="message-image">
                        <a href="{{ $imagePath }}" download>
                            <img src="{{ $imagePath }}" alt="image" class="click-zoom-image normal-image"
                                style="max-width: 250px; border-radius: 10px; margin-top: 10px;">
                        </a>
                    </div>
                </div>
            @endif --}}

            @if (!empty($imagePath))
                <div class="message {{ $userClass }}">
                    <strong class="username">{{ $message->full_name }}
                        <span class="timestamp">({{ $formattedDateTime }})</span></strong>
                    <div class="message-image">
                        @if ($forPdf ?? false)
                            {{-- PDF Mode --}}
                            @if ($imageExists)
                                @php
                                    [$width, $height] = getimagesize($absImagePath);
                                    $maxWidth = 250;
                                    $ratio = $maxWidth / $width;
                                    $newHeight = $height * $ratio;

                                    $imageData = base64_encode(file_get_contents($absImagePath));
                                    $mimeType = mime_content_type($absImagePath);
                                @endphp
                                <img src="data:{{ $mimeType }};base64,{{ $imageData }}" alt="Uploaded image"
                                    style="max-width: {{ $maxWidth }}px; 
                                height: {{ $newHeight }}px;
                                border-radius: 10px; 
                                margin-top: 10px;">
                            @else
                                <p style="color: red;">[Image file not found: {{ $image }}]</p>
                            @endif
                        @else
                            <a href="{{ $imagePath }}" download>
                                <img src="{{ $imagePath }}" alt="image" class="click-zoom-image normal-image"
                                    style="max-width: 250px; border-radius: 10px; margin-top: 10px;">
                            </a>
                        @endif
                    </div>
                </div>
            @endif
        @endif

        {{-- @if (!empty($message->image))
            @php
                $image = $message->image;
                $imageType = '';
                $imageSubType = 'images';

                \Log::info('Image from message', ['image' => $image]);

                if (Str::startsWith($image, 'balance_')) {
                    $imageType = 'balance';
                } elseif (Str::startsWith($image, 'cron_image_')) {
                    $imageType = 'cron_images';
                } else {
                    $imageType = 'webhook';
                }

                \Log::info('Image type determined', ['imageType' => $imageType]);

                // Generate the URL
                $imagePath = route('protected.image', [
                    'type' => $imageType,
                    'subtype' => $imageSubType,
                    'filename' => $image,
                ]);

                \Log::info('Generated image path', ['imagePath' => $imagePath]);

            @endphp

            @if (!empty($imagePath))
                <div class="message {{ $userClass }}">
                    <strong class="username">{{ $message->full_name }}
                        <span class="timestamp">({{ $formattedDateTime }})</span></strong>
                    <div class="message-image">
                        <a href="{{ $imagePath }}" download>
                            <img src="{{ $imagePath }}" alt="image" class="click-zoom-image normal-image"
                                style="max-width: 250px; border-radius: 10px; margin-top: 10px;">
                        </a>
                    </div>
                </div>
            @endif
        @endif --}}

        {{-- Display image if it exists --}}
        {{-- @if (!empty($message->image))
            @php
                $image = $message->image;
                $imageType = '';
                $imageSubType = 'images';

                //\Log::info('Image from message', ['image' => $image]);

                if (Str::startsWith($image, 'balance_')) {
                    $imageType = 'balance';
                    $imageSubType = 'images';
                } elseif (Str::startsWith($image, 'cron_image_')) {
                    $imageType = 'cron_images';
                    $imageSubType = null;
                } else {
                    $imageType = 'webhook';
                    $imageSubType = 'images';
                }

                //\Log::info('Image type determined', ['imageType' => $imageType]);

                // Generate the URL
                $imagePath = $imageSubType
                    ? route('protected.image', ['type' => $imageType, 'subtype' => $imageSubType, 'filename' => $image])
                    : route('protected.image.nosubtype', ['type' => $imageType, 'filename' => $image]);

                //\Log::info('Generated image path', ['imagePath' => $imagePath]);

            @endphp

            @if (!empty($imagePath))
                <div class="message {{ $userClass }}">
                    <strong class="username">{{ $message->full_name }}
                        <span class="timestamp">({{ $formattedDateTime }})</span></strong>
                    <div class="message-image">
                        <a href="{{ $imagePath }}" download>
                            <img src="{{ $imagePath }}" alt="image" class="click-zoom-image normal-image"
                                style="max-width: 250px; border-radius: 10px; margin-top: 10px;">
                        </a>
                    </div>
                </div>
            @endif
        @endif --}}

        {{-- Display file if it exists --}}
        @if (!empty($message->file))
            @php
                $fileExtension = pathinfo($message->file, PATHINFO_EXTENSION);
                $filePath = asset('assets/upload/webhook/files/' . $message->file);
            @endphp

            <div class="message {{ $userClass }}">
                <strong class="username">{{ $message->full_name }}
                    <span class="timestamp">({{ $formattedDateTime }})</span></strong>
                <div class="message-file" style="margin-top: 10px;">
                    @if (in_array($fileExtension, ['mp3', 'wav', 'ogg']))
                        <audio controls>
                            <source src="{{ $filePath }}" type="audio/{{ $fileExtension }}">
                            Your browser does not support the audio element.
                        </audio>
                    @elseif (in_array($fileExtension, ['mp4', 'webm']))
                        <video width="250" controls>
                            <source src="{{ $filePath }}" type="video/{{ $fileExtension }}">
                            Your browser does not support the video tag.
                        </video>
                    @else
                        <a href="{{ $filePath }}" download>
                            {{-- <i class="fas fa-file fa-2x text-primary" title="Download File"></i> --}}
                            <span>📄</span>
                            <strong style="margin-left: 10px;">{{ $message->file }}</strong>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        @php $lastUser = $message->full_name; @endphp
    @endforeach
@else
    <p>No messages found.</p>
@endif
