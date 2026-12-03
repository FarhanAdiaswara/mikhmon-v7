/**
 * Mikhmon Modern SaaS Dark theme for Highcharts JS (Tailwind Slate + Indigo)
 */

Highcharts.theme = {
	colors: ["#6366f1", "#10b981", "#38bdf8", "#f59e0b"],
	chart: {
		backgroundColor: 'transparent',
		borderColor: 'transparent',
		borderWidth: 0,
		className: 'dark-chart',
		plotBackgroundColor: 'transparent',
		plotBorderColor: '#1e293b',
		plotBorderWidth: 0,
		height: '300px',
		style: {
			fontFamily: 'Inter, ui-sans-serif, system-ui, -apple-system, sans-serif'
		}
	},
	title: {
		style: {
			color: '#f1f5f9',
			fontWeight: '600',
			fontSize: '14px'
		}
	},
	subtitle: {
		style: {
			color: '#94a3b8',
			fontWeight: '500',
			fontSize: '12px'
		}
	},
	xAxis: {
		gridLineColor: '#1e293b',
		gridLineWidth: 1,
		labels: {
			style: {
				color: '#94a3b8',
				fontSize: '11px'
			}
		},
		lineColor: '#334155',
		tickColor: '#334155',
		title: {
			style: {
				color: '#cbd5e1',
				fontWeight: '600',
				fontSize: '12px'
			}
		}
	},
	yAxis: {
		gridLineColor: '#1e293b',
		labels: {
			style: {
				color: '#94a3b8',
				fontSize: '11px'
			}
		},
		lineColor: '#334155',
		minorTickInterval: null,
		tickColor: '#334155',
		tickWidth: 0,
		title: {
			style: {
				color: '#cbd5e1',
				fontWeight: '600',
				fontSize: '12px'
			}
		}
	},
	plotOptions: {
		series: {
			fillOpacity: 0.14,
			lineWidth: 2
		}
	},
	tooltip: {
		backgroundColor: 'rgba(15, 23, 42, 0.94)',
		borderColor: '#334155',
		borderRadius: 10,
		style: {
			color: '#f8fafc',
			fontSize: '12px'
		}
	},
	legend: {
		itemStyle: {
			fontSize: '12px',
			fontWeight: '500',
			color: '#cbd5e1'
		},
		itemHoverStyle: {
			color: '#818cf8'
		},
		itemHiddenStyle: {
			color: '#475569'
		}
	},
	credits: {
		enabled: false
	}
};

var highchartsOptions = Highcharts.setOptions(Highcharts.theme);
