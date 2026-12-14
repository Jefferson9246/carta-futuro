@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<span class="seal">&#9673;</span> {!! $slot !!}
</a>
</td>
</tr>
