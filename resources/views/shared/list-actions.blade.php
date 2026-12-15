<div style="grid-column: 1 / -1" class="flex flex-wrap gap-2">
    <button type="submit" class="btn-primary">Filter</button>
    <a href="{{ url()->current() }}" class="btn-secondary">Reset</a>
    <button type="submit" name="export" value="pdf" class="btn-secondary">Download PDF</button>
    <button type="submit" name="export" value="xlsx" class="btn-secondary">Download Excel</button>
</div>
