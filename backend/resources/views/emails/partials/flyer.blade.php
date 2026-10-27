@php
    $themeKey = $theme ?? 'general';
    $themes = [
        'death' => [
            'sky1' => '#ffffff', 'sky2' => '#f4f6f9', 'sky3' => '#dfeaf4',
            'cloud1' => '#b9d3ea', 'cloud2' => '#b3cee8', 'cloud3' => '#d4e4f2',
            'cloud4' => '#a9cae6', 'cloud5' => '#5f9cc4',
            'ink' => '#2f5a85', 'gold' => '#e8c23a', 'name' => '#fff4c2',
            'text' => '#ffffff', 'leaf1' => '#3f7fc0', 'leaf2' => '#2f6aa8',
            'leaf3' => '#4a87c6', 'leaf4' => '#5d96cf', 'flower' => '#f2c21b',
            'eyebrow' => 'IN LOVING MEMORIES :',
        ],
        'birthday' => [
            'sky1' => '#fffdf5', 'sky2' => '#fff7e6', 'sky3' => '#ffe9c7',
            'cloud1' => '#ffd9a0', 'cloud2' => '#ffcf8f', 'cloud3' => '#ffe3bd',
            'cloud4' => '#ffc177', 'cloud5' => '#f79d3c',
            'ink' => '#b5570a', 'gold' => '#f4a825', 'name' => '#fffbe6',
            'text' => '#ffffff', 'leaf1' => '#f6a623', 'leaf2' => '#e07b1c',
            'leaf3' => '#ffb84d', 'leaf4' => '#ffc96b', 'flower' => '#ff5e7e',
            'eyebrow' => 'HAPPY BIRTHDAY :',
        ],
        'promotion' => [
            'sky1' => '#f6fff9', 'sky2' => '#eafaf0', 'sky3' => '#cdeedc',
            'cloud1' => '#a7e0c1', 'cloud2' => '#8fd6b2', 'cloud3' => '#c6ecd7',
            'cloud4' => '#71c79b', 'cloud5' => '#2f9c6a',
            'ink' => '#1d6b47', 'gold' => '#e8b93a', 'name' => '#eafff3',
            'text' => '#ffffff', 'leaf1' => '#2f9c6a', 'leaf2' => '#1d7a52',
            'leaf3' => '#3fb37c', 'leaf4' => '#5cc793', 'flower' => '#f2c21b',
            'eyebrow' => 'CONGRATULATIONS ON YOUR PROMOTION :',
        ],
        'transfer' => [
            'sky1' => '#f7f8ff', 'sky2' => '#eef0fb', 'sky3' => '#dfe3f7',
            'cloud1' => '#bcc4ea', 'cloud2' => '#aeb7e4', 'cloud3' => '#d5daf3',
            'cloud4' => '#98a3d8', 'cloud5' => '#5a67bf',
            'ink' => '#3b4699', 'gold' => '#e8c23a', 'name' => '#f2f3ff',
            'text' => '#ffffff', 'leaf1' => '#5a67bf', 'leaf2' => '#434fa3',
            'leaf3' => '#6f7bd0', 'leaf4' => '#8b96df', 'flower' => '#f2c21b',
            'eyebrow' => 'TRANSFER ANNOUNCEMENT :',
        ],
        'convention' => [
            'sky1' => '#fff8f4', 'sky2' => '#fdece2', 'sky3' => '#f8d8c4',
            'cloud1' => '#f0b892', 'cloud2' => '#eba87c', 'cloud3' => '#f5cdb0',
            'cloud4' => '#e29468', 'cloud5' => '#c96a3a',
            'ink' => '#9c4620', 'gold' => '#e8c23a', 'name' => '#fff2e6',
            'text' => '#ffffff', 'leaf1' => '#c96a3a', 'leaf2' => '#a94f24',
            'leaf3' => '#de8055', 'leaf4' => '#e9966f', 'flower' => '#f2c21b',
            'eyebrow' => 'CONVENTION :',
        ],
        'general' => [
            'sky1' => '#f8fbff', 'sky2' => '#eef4fb', 'sky3' => '#dbe8f5',
            'cloud1' => '#b3cde8', 'cloud2' => '#a3c2e2', 'cloud3' => '#ccdff2',
            'cloud4' => '#8db4da', 'cloud5' => '#4179b5',
            'ink' => '#2f5a85', 'gold' => '#e8c23a', 'name' => '#eef5ff',
            'text' => '#ffffff', 'leaf1' => '#3f7fc0', 'leaf2' => '#2f6aa8',
            'leaf3' => '#4a87c6', 'leaf4' => '#5d96cf', 'flower' => '#f2c21b',
            'eyebrow' => 'ANNOUNCEMENT :',
        ],
    ];
    $th = $themes[$themeKey] ?? $themes['general'];
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#dcdde0;padding:24px 12px;font-family:Montserrat,Arial,sans-serif;">
    <tr>
        <td align="center">
            <table role="presentation" width="540" cellpadding="0" cellspacing="0" style="width:540px;max-width:540px;background:{{ $th['sky1'] }};border-radius:4px;overflow:hidden;box-shadow:0 12px 30px rgba(0,0,0,.25);">
                {{-- Logo header --}}
                @if (! empty($logoUrl))
                    <tr>
                        <td align="center" style="background:{{ $th['sky1'] }};padding:20px 0 6px;">
                            <img src="{{ $logoUrl }}" alt="{{ $brandName ?? 'Logo' }}" width="150" style="display:block;width:150px;max-width:150px;height:auto;">
                        </td>
                    </tr>
                @endif

                {{-- Family / eyebrow + REST IN PEACE replacement --}}
                <tr>
                    <td align="center" style="padding:6px 24px 0;">
                        <p style="margin:0;color:{{ $th['ink'] }};font-size:15px;letter-spacing:.06em;">{{ $familyName }}</p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:2px 24px 0;">
                        <h1 style="margin:0;font-family:Oswald,Impact,Arial,sans-serif;font-weight:600;font-size:40px;letter-spacing:.01em;line-height:1.1;color:{{ $th['ink'] }};">{{ $headline }}</h1>
                    </td>
                </tr>

                {{-- Photo in gold ring --}}
                <tr>
                    <td align="center" style="padding:14px 0 0;">
                        <table role="presentation" cellpadding="0" cellspacing="0" style="width:250px;">
                            <tr>
                                <td align="center" style="width:250px;height:250px;border:5px solid {{ $th['gold'] }};border-radius:50%;overflow:hidden;background:#e9eef3;">
                                    @if (! empty($photoUrl))
                                        <img src="{{ $photoUrl }}" alt="{{ $name }}" width="240" style="display:block;width:240px;height:240px;object-fit:cover;border-radius:50%;">
                                    @else
                                        <div style="width:240px;height:240px;line-height:240px;color:#6b7a8a;font-size:14px;">&nbsp;</div>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                {{-- Name band --}}
                <tr>
                    <td align="center" bgcolor="{{ $th['cloud4'] }}" style="background-color:{{ $th['cloud4'] }};background-image:linear-gradient({{ $th['cloud4'] }},{{ $th['cloud5'] }});padding:22px 24px 6px;">
                        <p style="margin:0;color:{{ $th['text'] }};font-size:14px;letter-spacing:.12em;">{{ $th['eyebrow'] }}</p>
                        <p style="margin:4px 0 0;font-family:'Great Vibes','Segoe Script',cursive;font-size:38px;line-height:1.2;color:{{ $th['name'] }};text-shadow:0 1px 3px rgba(40,80,120,.45);">{{ $name }}</p>
                    </td>
                </tr>
                <tr>
                    <td align="center" bgcolor="{{ $th['cloud5'] }}" style="background-color:{{ $th['cloud5'] }};padding:0 24px;">
                        <table role="presentation" width="50%" cellpadding="0" cellspacing="0" style="width:50%;margin:0 auto;">
                            <tr><td style="height:2px;background:#ffffff;"></td></tr>
                        </table>
                    </td>
                </tr>

                {{-- Message --}}
                <tr>
                    <td align="center" bgcolor="{{ $th['cloud4'] }}" style="background-color:{{ $th['cloud4'] }};background-image:linear-gradient({{ $th['cloud4'] }},{{ $th['cloud5'] }});padding:12px 40px;">
                        <p style="margin:0;color:{{ $th['text'] }};font-size:13px;line-height:1.5;">{!! nl2br(e($message)) !!}</p>
                    </td>
                </tr>
                <tr>
                    <td align="center" bgcolor="{{ $th['cloud5'] }}" style="background-color:{{ $th['cloud5'] }};padding:0 24px;">
                        <table role="presentation" width="50%" cellpadding="0" cellspacing="0" style="width:50%;margin:0 auto;">
                            <tr><td style="height:2px;background:#ffffff;"></td></tr>
                        </table>
                    </td>
                </tr>

                {{-- Address / footer line --}}
                <tr>
                    <td align="center" bgcolor="{{ $th['cloud5'] }}" style="background-color:{{ $th['cloud5'] }};padding:14px 24px 24px;">
                        <p style="margin:0;color:{{ $th['text'] }};font-weight:600;font-size:15px;letter-spacing:.05em;">{{ $address }}</p>
                    </td>
                </tr>
            </table>

            <p style="margin:16px 0 0;font-size:12px;color:#888;">{{ $footerNote ?? ('Sent by ' . ($brandName ?? config('app.name'))) }}</p>
        </td>
    </tr>
</table>
