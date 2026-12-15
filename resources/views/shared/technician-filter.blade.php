<select name="technician_id" class="form-input" aria-label="Technician">
    <option value="">All technicians</option>
    @foreach($technicians as $technician)
        <option value="{{ $technician->id }}" @selected(request()->integer('technician_id') === $technician->id)>
            {{ $technician->name }} ({{ $technician->employee_code }})
        </option>
    @endforeach
</select>
@include('shared.list-actions')
