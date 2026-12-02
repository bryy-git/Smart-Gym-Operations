import json
import sys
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


INK = colors.HexColor('#17231E')
MUTED = colors.HexColor('#4F6259')
ACCENT = colors.HexColor('#C2F970')
PALE = colors.HexColor('#F0F6ED')
LINE = colors.HexColor('#DFE8DF')
MARGIN = 36
PAGE_WIDTH, PAGE_HEIGHT = landscape(A4)
CONTENT_WIDTH = PAGE_WIDTH - 2 * MARGIN


def build_pdf(data, logo_path):
    fonts = Path(reportlab_path).parent / 'fonts'
    pdfmetrics.registerFont(TTFont('ReportRegular', fonts / 'Vera.ttf'))
    pdfmetrics.registerFont(TTFont('ReportBold', fonts / 'VeraBd.ttf'))

    body = ParagraphStyle('Body', fontName='ReportRegular', fontSize=8.6, leading=12, textColor=INK)
    muted = ParagraphStyle('Muted', parent=body, textColor=MUTED)
    amount = ParagraphStyle('Amount', parent=body, fontName='ReportBold', alignment=TA_RIGHT)
    heading = ParagraphStyle('Heading', parent=body, fontName='ReportBold', textColor=colors.white)
    heading_amount = ParagraphStyle('HeadingAmount', parent=heading, alignment=TA_RIGHT)
    metric_label = ParagraphStyle('MetricLabel', parent=muted, fontName='ReportBold', fontSize=9, leading=13)
    metric_value = ParagraphStyle('MetricValue', parent=body, fontName='ReportBold', fontSize=20, leading=25)

    def paragraph(value, style=body):
        text = str(value) if value is not None and value != '' else '-'
        return Paragraph(escape(text), style)

    with Image.open(logo_path) as source:
        logo_image = source.convert('RGBA')
        logo_image.thumbnail((100, 100))
        logo = ImageReader(logo_image)

    def page_furniture(canvas, doc):
        canvas.saveState()
        canvas.setFillColor(INK)
        canvas.rect(0, PAGE_HEIGHT - 88, PAGE_WIDTH, 88, fill=1, stroke=0)
        canvas.setFillColor(ACCENT)
        canvas.rect(0, PAGE_HEIGHT - 91, PAGE_WIDTH, 3, fill=1, stroke=0)
        canvas.drawImage(logo, MARGIN, PAGE_HEIGHT - 68, width=45, height=45,
                         preserveAspectRatio=True, mask='auto')
        canvas.setFillColor(ACCENT)
        canvas.setFont('ReportBold', 9)
        canvas.drawString(MARGIN + 57, PAGE_HEIGHT - 34, 'SMARTGYM OPERATIONS')
        canvas.setFillColor(colors.white)
        canvas.setFont('ReportBold', 26)
        canvas.drawString(MARGIN + 57, PAGE_HEIGHT - 64, 'Payments Report')
        canvas.setFont('ReportRegular', 8)
        canvas.drawRightString(PAGE_WIDTH - MARGIN, PAGE_HEIGHT - 53, data['generated_at'])
        canvas.setStrokeColor(LINE)
        canvas.line(MARGIN, 31, PAGE_WIDTH - MARGIN, 31)
        canvas.setFillColor(MUTED)
        canvas.setFont('ReportRegular', 8)
        canvas.drawString(MARGIN, 18, 'SmartGym Operations')
        canvas.drawRightString(PAGE_WIDTH - MARGIN, 18, f'Page {doc.page}')
        canvas.restoreState()

    rows = data['rows']
    filters = data['filters']
    total = sum((Decimal(row['amount']) for row in rows), Decimal(0))
    date_from, date_to = filters.get('date_from'), filters.get('date_to')
    if date_from and date_to:
        period = date_from if date_from == date_to else f'{date_from} to {date_to}'
    elif date_from:
        period = f'From {date_from}'
    elif date_to:
        period = f'Through {date_to}'
    else:
        period = 'All dates'

    summary = Table([
        [paragraph('Payments', metric_label), paragraph('Total recorded (PHP)', metric_label), paragraph('Date range', metric_label)],
        [paragraph(f'{len(rows):,}', metric_value), paragraph(f'{total:,.2f}', metric_value), paragraph(period, metric_value)],
    ], colWidths=[133, 227, CONTENT_WIDTH - 360])
    summary.setStyle(TableStyle([
        ('BACKGROUND', (0, 0), (-1, -1), PALE),
        ('LINEAFTER', (0, 0), (1, -1), 1, colors.white),
        ('LEFTPADDING', (0, 0), (-1, -1), 13),
        ('TOPPADDING', (0, 0), (-1, 0), 10),
        ('BOTTOMPADDING', (0, 0), (-1, 0), 2),
        ('TOPPADDING', (0, 1), (-1, 1), 0),
        ('BOTTOMPADDING', (0, 1), (-1, 1), 10),
    ]))
    story = [summary, Spacer(1, 12)]
    if filters.get('method') or filters.get('search'):
        filter_labels = []
        if filters.get('method'):
            filter_labels.append(f"Payment method: {filters['method']}")
        if filters.get('search'):
            filter_labels.append(f"Search: {filters['search']}")
        story.extend([paragraph('   |   '.join(filter_labels), muted), Spacer(1, 10)])

    if rows:
        columns = ('Received', 'Member', 'Membership plan', 'Method', 'Reference', 'Amount (PHP)')
        entries = [[paragraph(label, heading if index < 5 else heading_amount) for index, label in enumerate(columns)]]
        entries.extend([
            paragraph(row['received'], muted), paragraph(row['member']), paragraph(row['plan']),
            paragraph(row['method']), paragraph(row['reference'], muted),
            paragraph(f"{Decimal(row['amount']):,.2f}", amount),
        ] for row in rows)
        table = LongTable(entries, colWidths=[127, 148, 158, 68, CONTENT_WIDTH - 601, 100], repeatRows=1)
        table.setStyle(TableStyle([
            ('BACKGROUND', (0, 0), (-1, 0), INK),
            ('ROWBACKGROUNDS', (0, 1), (-1, -1), [colors.white, colors.HexColor('#F8FAF7')]),
            ('LINEBELOW', (0, 1), (-1, -1), .4, LINE),
            ('VALIGN', (0, 0), (-1, -1), 'TOP'),
            ('LEFTPADDING', (0, 0), (-1, -1), 9),
            ('RIGHTPADDING', (0, 0), (-1, -1), 9),
            ('TOPPADDING', (0, 0), (-1, -1), 7),
            ('BOTTOMPADDING', (0, 0), (-1, -1), 7),
        ]))
        story.append(table)
    else:
        story.append(paragraph('No payments match the selected filters.', muted))

    output = BytesIO()
    document = SimpleDocTemplate(output, pagesize=(PAGE_WIDTH, PAGE_HEIGHT), leftMargin=MARGIN - 6,
                                 rightMargin=MARGIN - 6, topMargin=109, bottomMargin=43,
                                 title='SmartGym Payments Report', author='SmartGym Operations')
    document.build(story, onFirstPage=page_furniture, onLaterPages=page_furniture)
    return output.getvalue()


if __name__ == '__main__':
    payload = json.load(sys.stdin.buffer)
    sys.stdout.buffer.write(build_pdf(payload, Path(sys.argv[1])))
