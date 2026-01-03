<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Code Review Report - {{ $project->name }}</title>
    <style>
        @page {
            margin: 20mm;
        }
        
        body { 
            font-family: Arial, sans-serif; 
            font-size: 11pt;
            line-height: 1.4;
        }
        
        h1 { 
            color: #333; 
            page-break-after: avoid;
            margin-bottom: 15px;
        }
        
        h2 {
            page-break-after: avoid;
            margin-top: 20px;
            margin-bottom: 10px;
        }
        
        h3 {
            page-break-after: avoid;
            margin-top: 0;
            margin-bottom: 8px;
            font-size: 12pt;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin: 15px 0;
            page-break-inside: avoid;
        }
        
        th, td { 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: left; 
        }
        
        th { 
            background-color: #f2f2f2; 
            font-weight: bold;
        }
        
        tr {
            page-break-inside: avoid;
        }
        
        .badge { 
            padding: 3px 8px; 
            border-radius: 3px; 
            display: inline-block;
        }
        
        .badge-danger { 
            background-color: #dc3545; 
            color: white; 
        }
        
        .badge-warning { 
            background-color: #ffc107; 
            color: black; 
        }
        
        .badge-info { 
            background-color: #17a2b8; 
            color: white; 
        }
        
        .badge-success { 
            background-color: #28a745; 
            color: white; 
        }
        
        .violation-box {
            margin-bottom: 15px;
            border: 1px solid #ddd;
            padding: 12px;
            page-break-inside: avoid;
            page-break-after: auto;
            background-color: #fafafa;
            border-radius: 4px;
        }
        
        .violation-box p {
            margin: 6px 0;
            page-break-inside: avoid;
        }
        
        .violation-box p:last-child {
            margin-bottom: 0;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .no-break {
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <div class="no-break">
        <h1>Code Review Report: {{ $project->name }}</h1>
        <p><strong>Language:</strong> {{ $project->language }}</p>
        <p><strong>Quality Score:</strong> {{ number_format($project->quality_score ?? 0, 1) }}/100</p>
        <p><strong>Total Files:</strong> {{ $project->total_files }}</p>
        <p><strong>Generated:</strong> {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

    <h2>Summary</h2>
    <table>
        <tr>
            <th>Severity</th>
            <th>Count</th>
        </tr>
        @foreach($violationsBySeverity as $severity => $count)
            <tr>
                <td>{{ $severity }}</td>
                <td>{{ $count }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Violations by Category</h2>
    <table>
        <tr>
            <th>Category</th>
            <th>Count</th>
        </tr>
        @foreach($violationsByCategory as $category => $count)
            <tr>
                <td>{{ $category }}</td>
                <td>{{ $count }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Detailed Violations</h2>
    @foreach($project->violations as $violation)
        <div class="violation-box">
            <h3>{{ $violation->file->path }}</h3>
            <p><strong>Rule:</strong> {{ $violation->rule_name }}</p>
            <p><strong>Severity:</strong> <span class="badge badge-{{ strtolower($violation->severity === 'High' ? 'danger' : ($violation->severity === 'Medium' ? 'warning' : 'info')) }}">{{ $violation->severity }}</span></p>
            <p><strong>Description:</strong> {{ $violation->description }}</p>
            @if($violation->line_number)
                <p><strong>Line:</strong> {{ $violation->line_number }}</p>
            @endif
            <p><strong>Suggestion:</strong> {{ $violation->suggestion }}</p>
        </div>
    @endforeach
</body>
</html>
