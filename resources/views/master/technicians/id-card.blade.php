<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #1f1f1f; }
        .card { position: relative; width: 54mm; height: 86mm; overflow: hidden; background: #fff; text-align: center; }
        .top-line { height: 1.6mm; background: #ed1c24; }
        .header { width: 100%; margin-top: 2mm; padding: 0 3mm; border-collapse: collapse; }
        .header td { vertical-align: middle; height: 11mm; }
        .header .left { width: 50%; text-align: left; }
        .header .right { width: 50%; text-align: right; }
        .logo-ihhh { height: 9mm; }
        .logo-brand { max-width: 22mm; max-height: 9mm; }
        .photo, .initials { display: block; margin: 2.5mm auto 2mm; width: 26mm; height: 31mm; border: .4mm solid #bbb; object-fit: cover; }
        .initials { line-height: 31mm; background: #fce8e9; color: #ed1c24; font-size: 10mm; font-weight: bold; }
        .name { margin: 0 2mm; font-size: 4.2mm; line-height: 5mm; font-weight: bold; text-transform: uppercase; }
        .designation { margin-top: .6mm; font-size: 3.2mm; line-height: 4mm; }
        .blood { margin-top: .6mm; font-size: 3.2mm; line-height: 4mm; }
        .validity { margin-top: 2mm; color: #ed1c24; font-size: 3.2mm; line-height: 4mm; font-weight: bold; }
        .bottom { position: absolute; left: 0; right: 0; bottom: 0; height: 15mm; padding: 1.8mm 2mm 0; background: #ed1c24; color: #fff; }
        .bottom .company { font-size: 2.9mm; line-height: 3.5mm; font-weight: bold; text-transform: uppercase; }
        .bottom .sub { margin-top: .8mm; font-size: 2.2mm; line-height: 2.8mm; }
    </style>
</head>
<body>
<div class="card">
    <div class="top-line"></div>
    <table class="header">
        <tr>
            <td class="left"><img class="logo-ihhh" src="{{ $logo }}" alt="IHHH"></td>
            <td class="right"><img class="logo-brand" src="{{ $brandLogo }}" alt="{{ $brandName }}"></td>
        </tr>
    </table>
    @if($photo)
        <img class="photo" src="{{ $photo }}" alt="Technician photo">
    @else
        <div class="initials">{{ str($technician->name)->substr(0, 1)->upper() }}</div>
    @endif
    <div class="name">{{ $technician->name }}</div>
    <div class="designation">{{ $technician->designation ?: 'Technician' }}</div>
    @if($technician->blood_group)
        <div class="blood">Blood Group : {{ $technician->blood_group }}</div>
    @endif
    @if($technician->id_card_valid_till)
        <div class="validity">Valid till {{ $technician->id_card_valid_till->format('d/m/Y') }}</div>
    @endif
    <div class="bottom">
        <div class="company">Kutchina Home Makers Pvt. Ltd.</div>
        <div class="sub">Authorised Service Centre</div>
    </div>
</div>
</body>
</html>
