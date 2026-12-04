import json
import sys
from datetime import date
from decimal import Decimal
from io import BytesIO
from pathlib import Path
from xml.sax.saxutils import escape

from PIL import Image
from reportlab import __file__ as reportlab_path
from reportlab.lib import colors
from reportlab.lib.enums import TA_RIGHT
from reportlab.lib.pagesizes import A4, landscape
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.utils import ImageReader
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import LongTable, Paragraph, SimpleDocTemplate, Spacer, Table, TableStyle


INK = colors.HexColor('#16263D')
MUTED = colors.HexColor('#4F6179')
BLUE = colors.HexColor('#244F85')
PALE = colors.HexColor('#EEF4FC')
STRIPE = colors.HexColor('#F8FAFD')
LINE = colors.HexColor('#DCE4EE')
MARGIN = 38
PAGE_WIDTH, PAGE_HEIGHT = landscape(A4)
CONTENT_WIDTH = PAGE_WIDTH - 2 * MARGIN


def format_date(value, include_year=True):
    return f'{value:%b} {value.day}' + (f', {value.year}' if include_year else '')


def report_period(filters):
    start = date.fromisoformat(filters['date_from']) if filters.get('date_from') else None
    end = date.fromisoformat(filters['date_to']) if filters.get('date_to') else None
    if start and end:
        if start == end:
            return format_date(start)
        return f'{format_date(start, start.year != end.year)} - {format_date(end)}'
    if start:
        return f'From {format_date(start)}'
    if end:
        return f'Through {format_date(end)}'
    return 'All dates'


def build_pdf(data, logo_path):
    fonts = Path(reportlab_path).parent / 'fonts'
    pdfmetrics.registerFont(TTFont('ReportRegular', fonts / 'Vera.ttf'))
    pdfmetrics.registerFont(TTFont('ReportBold', fonts / 'VeraBd.ttf'))

    body = ParagraphStyle('Body', fontName='ReportRegular', fontSize=9, leading=13, textColor=INK)
    bold = ParagraphStyle('Bold', parent=body, fontName='ReportBold')
    amount = ParagraphStyle('Amount', parent=body, fontName='ReportBold', alignment=TA_RIGHT)
    column = ParagraphStyle('Column', parent=bold, fontSize=8, textColor=BLUE)
    column_amount = ParagraphStyle('ColumnAmount', parent=column, alignment=TA_RIGHT)
    metric_label = ParagraphStyle('MetricLabel', parent=bold, fontSize=8.5, textColor=MUTED)
    metric_value = ParagraphStyle('MetricValue', parent=bold, fontSize=17, leading=23)
    period_value = ParagraphStyle('PeriodValue', parent=metric_value, fontSize=14)
    section = ParagraphStyle('Section', parent=bold, fontSize=13, leading=17, keepWithNext=True)
    filter_detail = ParagraphStyle('FilterDetail', parent=body, textColor=MUTED, keepWithNext=True)

    def paragraph(value, style=body):
        text = str(value) if value is not None and value != '' else '-'
        return Paragraph(escape(text), style)

    with Image.open(logo_path) as source:
        logo_image = source.convert('RGBA')
        logo_image.thumbnail((100, 100))
        logo = ImageReader(logo_image)

    def page_furniture(canvas, doc):
        canvas.saveState()
        canvas.setFillColor(BLUE)
        canvas.rect(MARGIN, PAGE_HEIGHT - 31, 28, 3, fill=1, stroke=0)
        canvas.saveState()
        logo_clip = canvas.beginPath()
        logo_clip.circle(MARGIN + 20, PAGE_HEIGHT - 63, 20)
        canvas.clipPath(logo_clip, stroke=0)
        canvas.drawImage(logo, MARGIN, PAGE_HEIGHT - 83, width=40, height=40,
                         preserveAspectRatio=True, mask='auto')
        canvas.restoreState()
        canvas.setFillColor(BLUE)
        canvas.setFont('ReportBold', 8)
        canvas.drawString(MARGIN + 51, PAGE_HEIGHT - 52, 'SMARTGYM OPERATIONS')
        canvas.setFillColor(INK)
        canvas.setFont('ReportBold', 26)
        canvas.drawString(MARGIN + 50, PAGE_HEIGHT - 78, 'Payments Report')
        canvas.setFillColor(MUTED)
        canvas.setFont('ReportBold', 8)
        canvas.drawRightString(PAGE_WIDTH - MARGIN, PAGE_HEIGHT - 52, 'GENERATED')
        canvas.setFillColor(INK)
        canvas.setFont('ReportRegular', 9)
        canvas.drawRightString(
            PAGE_WIDTH - MARGIN, PAGE_HEIGHT - 69,
            f"{data['generated_date']} at {data['generated_time']} PHT",
        )
        canvas.setStrokeColor(LINE)
        canvas.line(MARGIN, PAGE_HEIGHT - 96, PAGE_WIDTH - MARGIN, PAGE_HEIGHT - 96)
        canvas.line(MARGIN, 35, PAGE_WIDTH - MARGIN, 35)
        canvas.setFillColor(MUTED)
        canvas.setFont('ReportRegular', 8)
        canvas.drawString(MARGIN, 22, 'PHT = Philippine Time (UTC+08:00)')
        canvas.drawRightString(PAGE_WIDTH - MARGIN, 22, f'Page {doc.page}')
        canvas.restoreState()

    rows = data['rows']
    filters = data['filters']
    total = sum((Decimal(row['amount']) for row in rows), Decimal(0))
    summary = Table([
        [paragraph('Payment period', metric_label), paragraph('Payments', metric_label), paragraph('Total recorded (PHP)', metric_label)],
        [paragraph(report_period(filters), period_value), paragraph(f'{len(rows):,}', metric_value), paragraph(f'{total:,.2f}', metric_value)],
    ], colWidths=[CONTENT_WIDTH - 378, 140, 238])
    summary.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, -1), PALE),
        ('LINEAFTER', (0, 0), (1, -1), 0.7, LINE),
        ('LEFTPADDING', (0, 0), (-1, -1), 15),
        ('TOPPADDING', (0, 0), (-1, 0), 11),
        ('BOTTOMPADDING', (0, 0), (-1, 0), 1),
        ('TOPPADDING', (0, 1), (-1, 1), 0),
        ('BOTTOMPADDING', (0, 1), (-1, 1), 12),
    ]))
    story = [summary, Spacer(1, 19), paragraph('Payment records', section)]
    if filters.get('method') or filters.get('search'):
        filter_labels = []
        if filters.get('method'):
            filter_labels.append(f"Payment method: {filters['method']}")
        if filters.get('search'):
            filter_labels.append(f"Search: {filters['search']}")
        story.append(paragraph('   |   '.join(filter_labels), filter_detail))
    story.append(Spacer(1, 8))

    if rows:
        columns = ('Received (PHT)', 'Member', 'Membership plan', 'Method', 'Reference', 'Amount (PHP)')
        entries = [[paragraph(label, column if index < 5 else column_amount) for index, label in enumerate(columns)]]
        entries.extend([
            Paragraph(f"{escape(row['received_date'])}<br/><font color='{MUTED.hexval()}'>{escape(row['received_time'])}</font>", body),
            paragraph(row['member'], bold), paragraph(row['plan']), paragraph(row['method']), paragraph(row['reference']),
            paragraph(f"{Decimal(row['amount']):,.2f}", amount),
        ] for row in rows)
        table = LongTable(entries, colWidths=[114, 159, 156, 66, CONTENT_WIDTH - 605, 110], repeatRows=1)
        table.setStyle(TableStyle([
            ('BACKGROUND', (0, 0), (-1, 0), PALE),
            ('LINEBELOW', (0, 0), (-1, 0), 0.8, LINE),
            ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.white, STRIPE]),
            ('LINEBELOW', (0, 1), (-1, -1), 0.45, LINE),
            ('VALIGN', (0, 0), (-1, -1), 'TOP'),
            ('LEFTPADDING', (0, 0), (-1, -1), 10),
            ('RIGHTPADDING', (0, 0), (-1, -1), 10),
            ('TOPPADDING', (0, 0), (-1, -1), 8),
            ('BOTTOMPADDING', (0, 0), (-1, -1), 8),
        ]))
        story.append(table)
    else:
        story.append(paragraph('No payments match the selected filters.', filter_detail))

    output = BytesIO()
    document = SimpleDocTemplate(output, pagesize=(PAGE_WIDTH, PAGE_HEIGHT), leftMargin=MARGIN - 6,
                                 rightMargin=MARGIN - 6, topMargin=106, bottomMargin=46,
                                 title='SmartGym Payments Report', author='SmartGym Operations')
    document.build(story, onFirstPage=page_furniture, onLaterPages=page_furniture)
    return output.getvalue()


if __name__ == '__main__':
    payload = json.load(sys.stdin.buffer)
    sys.stdout.buffer.write(build_pdf(payload, Path(sys.argv[1])))
