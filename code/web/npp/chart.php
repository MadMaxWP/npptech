<?php
$type = isset($_GET['type']) ? $_GET['type'] : 'redirect';
$name;
switch ($type) {
	case "article":
	case "articles":
		$name = "unreviewedArticles";
		break;
	case "redirect":
	case "redirects":
	default:
		$name = "unreviewedRedirects";
}
?>
<head>
<style>
body {
  font-family: Roboto, sans-serif;
}

#chart {
  max-width: 650px;
  margin: 35px auto;
}
</style>

<script src="https://tools-static.wmflabs.org/cdnjs/ajax/libs/apexcharts/3.37.0/apexcharts.js"></script>
<script src="https://tools-static.wmflabs.org/cdnjs/ajax/libs/jquery/3.6.3/jquery.min.js"></script>

</head>

<body>
<div id="chart">
</div>
<script>
var options = {
	chart: {
		type: 'line'
	},
	series: [],
	title: {
		text: 'NPP Stats',
	},
	noData: {
		text: 'Loading...'
	}
	}

var chart = new ApexCharts(document.querySelector("#chart"), options);
chart.render();

var url = 'data.php?type=<?=$name?>';

$.getJSON(url, function(response) {
  chart.updateSeries([{
    name: '<?=$name?>',
    data: response
  }])
});

</script>
<body>
