<?php
$type = isset($_GET['type']) ? $_GET['type'] : 'redirect';
$period = isset($_GET['period']) ? $_GET['period'] : 182;
if ( $period > 1000 ) {
	$period = 1000;
}
$allCharts = array( "reviewers", "activeReviewers", "unreviewedArticles", "unreviewedRedirects", "reviewedArticles", "reviewedRedirects", "autoreviewedRedirects", "unreviewedDrafts");
$name;
switch ($type) {
        case "reviewedArticle":
        case "reviewedArticles":
                $name = "reviewedArticles";
                break;
        case "reviewedRedirect":
        case "reviewedRedirects":
                $name = "reviewedRedirects";
                break;
	case "activeReviewer":
	case "activeReviewers":
		$name = "activeReviewers";
		break;
	case "reviewer":
	case "reviewers":
		$name = "reviewers";
		break;
	case "article":
	case "articles":
	case "unreviewedArticles":
		$name = "unreviewedArticles";
		break;
	case "permBacklog":
		$name = "permBacklog";
		break;
	case "autoreviewedRedirects":
		$name = "autoreviewedRedirects";
		break;
	case "unreviewedDrafts":
		$name = "unreviewedDrafts";
		break;
	case "redirect":
	case "redirects":
	default:
		$name = "unreviewedRedirects";
}
?>
<head>

<link rel="stylesheet" href="https://tools-static.wmflabs.org/cdnjs/ajax/libs/codex-design-tokens/2.6.0/theme-wikimedia-ui.css">
<link rel="stylesheet" href="https://tools-static.wmflabs.org/cdnjs/ajax/libs/codex/2.5.1/codex.style.css">

<style>
body {
	font-family: Roboto, sans-serif;
	margin: 0;
	padding: 0;
	background: var(--background-color-base, #fff);
	color: var(--color-base, #202122);
}

#layout {
	display: flex;
	align-items: flex-start;
	gap: 40px;
	width: 100%;
	margin: 35px 0;
	padding: 0 30px 0 18px;
}

#menu {
	width: 230px;
	flex: 0 0 230px;
	background: var(--background-color-base, #fff);
	position: static;
	box-shadow: none;
	border: 1px solid var(--border-color-subtle, #c8ccd1);
	border-radius: 2px;
}

#menu .cdx-menu__listbox {
	max-height: none;
}

#menu .cdx-menu-item {
	border-bottom: 1px solid var(--border-color-subtle, #c8ccd1);
}

#menu .cdx-menu-item:last-child {
	border-bottom: 0;
}

#menu .cdx-menu-item--enabled:hover {
	background-color: var(--background-color-interactive-subtle--hover, #eaecf0);
	cursor: pointer;
}

#menu .cdx-menu-item--selected {
	border-left: 3px solid var(--border-color-progressive, #36c);
	padding-left: 9px;
}

.npp-menu-icon {
	display: flex;
	align-items: center;
	justify-content: center;
	width: 28px;
	height: 28px;
	flex: 0 0 28px;
	border-radius: 50%;
	background: var(--background-color-interactive-subtle, #f8f9fa);
}

.npp-menu-icon img {
	width: 18px;
	height: 18px;
	display: block;
}

#chart-container {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	align-items: center;
}

#chart {
	width: min(900px, 100%);
	max-width: 900px;
	margin: 0 auto;
}

#links {
	font-size: small;
}

@media (max-width: 700px) {
	#layout {
		flex-direction: column;
		gap: 20px;
		margin: 20px 0;
		padding: 0 15px;
	}

	#menu {
		width: 100%;
		flex: none;
	}

	#chart-container {
		width: 100%;
		display: block;
	}

	#chart {
		width: 100%;
		max-width: none;
		margin: 0;
	}
}
</style>

<script src="https://tools-static.wmflabs.org/cdnjs/ajax/libs/apexcharts/3.37.0/apexcharts.js"></script>
<script src="https://tools-static.wmflabs.org/cdnjs/ajax/libs/jquery/3.6.3/jquery.min.js"></script>

</head>

<body>

<div id="layout">

	<nav id="menu" class="cdx-menu">

		<ul class="cdx-menu__listbox">

		<?php
		$iconBase = 'https://tools-static.wmflabs.org/cdnjs/ajax/libs/codex-icons/2.6.2/images';

		$menuItems = array(
			"reviewers" => array(
				"label" => "Reviewers",
				"icon" => "userGroup"
			),
			"activeReviewers" => array(
				"label" => "Active Reviewers",
				"icon" => "userActive"
			),
			"unreviewedArticles" => array(
				"label" => "Unreviewed Articles",
				"icon" => "article"
			),
			"unreviewedRedirects" => array(
				"label" => "Unreviewed Redirects",
				"icon" => "articleRedirect"
			),
			"reviewedArticles" => array(
				"label" => "Reviewed Articles",
				"icon" => "articleCheck"
			),
			"reviewedRedirects" => array(
				"label" => "Reviewed Redirects",
				"icon" => "articleCheck"
			),
			"autoreviewedRedirects" => array(
				"label" => "Autoreviewed Redirects",
				"icon" => "robot"
			),
			"unreviewedDrafts" => array(
				"label" => "Unreviewed Drafts",
				"icon" => "article"
			)
		);

		foreach ($menuItems as $chart => $item) {

			$current = ($name === $chart);

			$itemClass = 'cdx-menu-item cdx-menu-item--enabled';
			if ($current) {
				$itemClass .= ' cdx-menu-item--selected';
			}

			echo '<li class="' . $itemClass . '">';

			if ($current) {
				echo '<span class="cdx-menu-item__content">';
			} else {
				echo '<a class="cdx-menu-item__content" href="chart.php?type=' . $chart . '">';
			}

			echo '<span class="npp-menu-icon">';
			echo '<img src="' . $iconBase . '/' . $item["icon"] . '.svg" alt="">';
			echo '</span>';

			echo '<span class="cdx-menu-item__text">';
			echo '<span class="cdx-menu-item__text__label">' . $item["label"] . '</span>';
			echo '</span>';

			if ($current) {
				echo '</span>';
			} else {
				echo '</a>';
			}

			echo '</li>';
		}
		?>

		</ul>

	</nav>

	<div id="chart-container">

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
			},
			title: {
				text: '<?=ucfirst($name)?>'
			}
		}

		var chart = new ApexCharts(document.querySelector("#chart"), options);
		chart.render();

		var url = 'data.php?type=<?=$name?>&period=<?=$period?>';

		$.getJSON(url, function(response) {
			chart.updateSeries([{
				name: '<?=$name?>',
				data: response
			}])
		});

		</script>

		<?php
			if ( in_array( $type, array( "reviewer", "reviewers")  ) ) {
				echo '<a href="https://en.wikipedia.org/wiki/Special:Log?type=rights&user=&page=&wpdate=&tagfilter=&subtype=rights&wpFormIdentifier=logeventslist"><p style="text-align:center">Permission Log</p></a>';
			} else if ( $type === "permBacklog" ) {
				echo '<a href="https://en.wikipedia.org/wiki/Wikipedia:Requests_for_permissions/New_page_reviewer"><p style="text-align:center">RfP-NPR</p></a>';
			}
		?>

	</div>

</div>

<div style="float:right;"><img src="images/CC-0.png"/></div>

</body>