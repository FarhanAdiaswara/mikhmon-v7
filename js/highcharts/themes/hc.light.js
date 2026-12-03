/**
 * Mikhmon Modern SaaS Light theme for Highcharts JS (Tailwind Slate + Indigo)
 */

Highcharts.theme = {
	colors: ["#4f46e5", "#10b981", "#0284c7", "#f59e0b"],
	chart: {
		backgroundColor: 'transparent',
		borderColor: 'transparent',
		borderWidth: 0,
		className: 'light-chart',
		plotBackgroundColor: 'transparent',
		plotBorderColor: '#e2e8f0',
		plotBorderWidth: 0,
		height: '300px',
		style: {
			fontFamily: 'Inter, ui-sans-serif, system-ui, -apple-system, sans-serif'
		}
	},
	title: {
		style: {
			color: '#0f172a',
			fontWeight: '600',
			fontSize: '14px'
		}
	},
	subtitle: {
		style: {
			color: '#64748b',
			fontWeight: '500',
			fontSize: '12px'
		}
	},
	xAxis: {
		gridLineColor: '#f1f5f9',
		gridLineWidth: 1,
		labels: {
			style: {
				color: '#64748b',
				fontSize: '11px'
			}
		},
		lineColor: '#e2e8f0',
		tickColor: '#e2e8f0',
		title: {
			style: {
				color: '#475569',
				fontWeight: '600',
				fontSize: '12px'
			}
		}
	},
	yAxis: {
		gridLineColor: '#f1f5f9',
		labels: {
			style: {
				color: '#64748b',
				fontSize: '11px'
			}
		},
		lineColor: '#e2e8f0',
		minorTickInterval: null,
		tickColor: '#e2e8f0',
		tickWidth: 0,
		title: {
			style: {
				color: '#475569',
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
		backgroundColor: 'rgba(255, 255, 255, 0.96)',
		borderColor: '#e2e8f0',
		borderRadius: 10,
		style: {
			color: '#0f172a',
			fontSize: '12px'
		}
	},
	legend: {
		itemStyle: {
			fontSize: '12px',
			fontWeight: '500',
			color: '#334155'
		},
		itemHoverStyle: {
			color: '#4f46e5'
		},
		itemHiddenStyle: {
			color: '#cbd5e1'
		}
	},
	credits: {
		enabled: false
	}
};

var highchartsOptions = Highcharts.setOptions(Highcharts.theme);
