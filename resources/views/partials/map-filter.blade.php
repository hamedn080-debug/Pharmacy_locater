{{-- Repaints the light OpenStreetMap tiles in the browser: brightness goes in, a colour of our palette comes out.
     From left (black text) to right (white roads). --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <filter id="map-night" color-interpolation-filters="sRGB" x="0" y="0" width="1" height="1">
        <feColorMatrix values="0.6 0.6 -0.2 0 0  0.6 0.6 -0.2 0 0  0.6 0.6 -0.2 0 0  0 0 0 1 0"/>
        <feComponentTransfer>
            <feFuncR type="table" tableValues=".89 .89 .89 .89 .89 .89 .89 .78 .75 .75 .75 .73 .7 .67 .55 .57 .47 .37 .44 .42 .72"/>
            <feFuncG type="table" tableValues=".76 .76 .76 .76 .76 .76 .76 .55 .48 .47 .46 .42 .38 .35 .29 .29 .2 .12 .24 .15 .39"/>
            <feFuncB type="table" tableValues=".91 .91 .91 .91 .91 .91 .91 .78 .75 .74 .73 .7 .68 .67 .66 .65 .5 .41 .47 .44 .68"/>
        </feComponentTransfer>
    </filter>
</svg>
