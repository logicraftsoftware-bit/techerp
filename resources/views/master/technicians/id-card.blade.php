<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #1f1f1f; }
        .card { position: relative; width: 54mm; height: 86mm; overflow: hidden; background: #fff; text-align: center; }
        .top-line { height: 1.2mm; background: #ed1c24; }
        .header { width: 100%; margin-top: 1.5mm; padding: 0 3mm; border-collapse: collapse; }
        .header td { vertical-align: middle; height: 10mm; }
        .header .left { width: 50%; text-align: left; }
        .header .right { width: 50%; text-align: right; }
        .logo-ihhh { height: 8.5mm; }
        .logo-brand { max-width: 22mm; max-height: 9mm; }
        .photo, .initials { display: block; margin: 2mm auto 1.5mm; width: 23mm; height: 27mm; border: .3mm solid #999; object-fit: cover; }
        .initials { line-height: 27mm; background: #f1f1f1; color: #555; font-size: 10mm; font-weight: bold; }
        .name { margin: 0 2mm; height: 8.6mm; overflow: hidden; font-size: 3.6mm; line-height: 4.3mm; font-weight: bold; text-transform: uppercase; }
        .designation { margin-top: .4mm; font-size: 3.2mm; line-height: 4mm; }
        .blood { font-size: 3.2mm; line-height: 4mm; }
        .validity { margin-top: 1mm; font-size: 3.2mm; line-height: 4mm; }
        .bottom { position: absolute; left: 2mm; right: 2mm; bottom: 1.5mm; padding-top: 1.2mm; border-top: .3mm solid #ccc; }
        .bottom .company { white-space: nowrap; font-size: 2.2mm; line-height: 3mm; font-weight: bold; text-transform: uppercase; }
        .bottom .sub { font-size: 2.3mm; line-height: 3mm; }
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
