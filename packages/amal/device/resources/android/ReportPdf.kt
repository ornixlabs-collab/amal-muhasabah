package com.amal.plugins.device

import android.content.Context
import android.graphics.Canvas
import android.graphics.Color
import android.graphics.Paint
import android.graphics.Path
import android.graphics.RectF
import android.graphics.Typeface
import android.graphics.pdf.PdfDocument
import android.text.Layout
import android.text.StaticLayout
import android.text.TextPaint
import org.json.JSONArray
import org.json.JSONObject
import java.io.File

/**
 * Draws a report on A4 pages (sizes in points, 72 to the inch). Android lays
 * out the text, so Bengali letters join as they do on screen. The report's
 * shape is described by App\Services\ReportExporter.
 */
class ReportPdf(context: Context, private val report: JSONObject) {
    private val regular = font(context, "NotoSansBengali-Regular", Typeface.DEFAULT)
    private val semiBold = font(context, "NotoSansBengali-SemiBold", Typeface.DEFAULT_BOLD)
    private val bold = font(context, "NotoSansBengali-Bold", Typeface.DEFAULT_BOLD)

    private val document = PdfDocument()
    private val shape = Paint(Paint.ANTI_ALIAS_FLAG)
    private lateinit var page: PdfDocument.Page
    private lateinit var canvas: Canvas
    private var pageNumber = 0
    private var y = 0f

    fun writeTo(target: File) {
        try {
            startPage()
            header()
            val blocks = report.optJSONArray("blocks") ?: JSONArray()
            for (index in 0 until blocks.length()) block(blocks.getJSONObject(index))
            endPage()
            target.outputStream().use { document.writeTo(it) }
        } finally {
            document.close()
        }
    }

    // ---- Pages ----

    private fun startPage() {
        pageNumber++
        page = document.startPage(PdfDocument.PageInfo.Builder(PAGE_WIDTH, PAGE_HEIGHT, pageNumber).create())
        canvas = page.canvas
        y = MARGIN
    }

    private fun endPage() {
        line(FOOTER_TOP)
        draw(layout(report.optString("footer"), 9f, MUTED, regular, CONTENT_WIDTH, Layout.Alignment.ALIGN_CENTER), MARGIN, FOOTER_TOP + 8f)
        document.finishPage(page)
    }

    /** Moves to a new page when $height does not fit; true when it did. */
    private fun ensureRoom(height: Float): Boolean {
        if (y + height <= BOTTOM) return false
        endPage()
        startPage()
        return true
    }

    // ---- Parts ----

    private fun header() {
        val app = layout(report.optString("app"), 11f, GOLD_LIGHT, semiBold, HEADER_TEXT_WIDTH)
        val heading = layout(report.optString("heading"), 19f, Color.WHITE, bold, HEADER_TEXT_WIDTH)
        val summary = layout(report.optString("summary"), 11f, Color.WHITE, regular, HEADER_TEXT_WIDTH)
        val height = PADDING * 2 + app.height + heading.height + summary.height + 4f

        fill(RectF(MARGIN, y, MARGIN + CONTENT_WIDTH, y + height), 12f, GREEN)
        var top = y + PADDING
        for (part in listOf(app, heading, summary)) {
            draw(part, MARGIN + PADDING, top)
            top += part.height + 2f
        }
        val percent = layout(report.optString("percent"), 32f, GOLD_LIGHT, bold, PERCENT_WIDTH.toInt(), Layout.Alignment.ALIGN_OPPOSITE)
        draw(percent, MARGIN + CONTENT_WIDTH - PADDING - PERCENT_WIDTH, y + (height - percent.height) / 2)
        y += height + 18f
    }

    private fun block(block: JSONObject) {
        val rows = block.optJSONArray("rows") ?: return
        if (rows.length() == 0) return
        // A heading never stands alone at the foot of a page.
        ensureRoom(HEADING_HEIGHT + MIN_ROW * 2)
        heading(block)
        for (index in 0 until rows.length()) {
            val row = rows.getJSONObject(index)
            val label = layout(row.optString("label"), 11f, INK, regular, LABEL_WIDTH)
            val height = maxOf(MIN_ROW, label.height + 8f)
            if (ensureRoom(height)) heading(block)
            draw(label, MARGIN, y + (height - label.height) / 2)
            row.optJSONArray("cells")?.let { cells(it, y + height / 2) }
            if (row.has("ratio")) bar(row.optDouble("ratio", 0.0).toFloat(), y + height / 2)
            value(row.optString("value"), height)
            y += height
            line(y)
        }
        y += 14f
    }

    private fun heading(block: JSONObject) {
        val columns = block.optJSONArray("columns")
        draw(layout(block.optString("heading"), 12.5f, GREEN, semiBold, if (columns == null) CONTENT_WIDTH else LABEL_WIDTH), MARGIN, y)
        if (columns != null) {
            for (index in 0 until columns.length()) {
                val name = layout(columns.optString(index), 9f, MUTED, regular, CELL_WIDTH.toInt(), Layout.Alignment.ALIGN_CENTER)
                draw(name, GRID_LEFT + CELL_WIDTH * index, y + 4f)
            }
        }
        y += HEADING_HEIGHT
        line(y, GOLD)
    }

    private fun value(text: String, rowHeight: Float) {
        val value = layout(text, 11f, GREEN, semiBold, VALUE_WIDTH.toInt(), Layout.Alignment.ALIGN_OPPOSITE)
        draw(value, MARGIN + CONTENT_WIDTH - VALUE_WIDTH, y + (rowHeight - value.height) / 2)
    }

    private fun cells(states: JSONArray, middle: Float) {
        for (index in 0 until states.length()) {
            val x = GRID_LEFT + CELL_WIDTH * index + CELL_WIDTH / 2
            when (states.optString(index)) {
                "done" -> {
                    shape.style = Paint.Style.FILL
                    shape.color = GREEN
                    canvas.drawCircle(x, middle, 6f, shape)
                    tick(x, middle, Color.WHITE)
                }
                "covered" -> tick(x, middle, GREEN)
                "missed" -> {
                    outline(MISSED, 1f)
                    canvas.drawCircle(x, middle, 5.5f, shape)
                }
                else -> {
                    shape.style = Paint.Style.FILL
                    shape.color = LINE
                    canvas.drawCircle(x, middle, 1.4f, shape)
                }
            }
        }
    }

    private fun tick(x: Float, middle: Float, color: Int) {
        outline(color, 1.5f)
        canvas.drawPath(Path().apply {
            moveTo(x - 2.8f, middle + 0.2f)
            lineTo(x - 0.8f, middle + 2.3f)
            lineTo(x + 3f, middle - 2.1f)
        }, shape)
    }

    private fun bar(ratio: Float, middle: Float) {
        val width = CELL_WIDTH * 7
        fill(RectF(GRID_LEFT, middle - 4f, GRID_LEFT + width, middle + 4f), 4f, TRACK)
        val filled = width * ratio.coerceIn(0f, 1f)
        if (filled > 0f) fill(RectF(GRID_LEFT, middle - 4f, GRID_LEFT + maxOf(filled, 8f), middle + 4f), 4f, GREEN)
    }

    // ---- Drawing ----

    private fun outline(color: Int, width: Float) {
        shape.style = Paint.Style.STROKE
        shape.strokeCap = Paint.Cap.ROUND
        shape.strokeWidth = width
        shape.color = color
    }

    private fun fill(area: RectF, radius: Float, color: Int) {
        shape.style = Paint.Style.FILL
        shape.color = color
        canvas.drawRoundRect(area, radius, radius, shape)
    }

    private fun line(at: Float, color: Int = LINE) {
        outline(color, 0.6f)
        canvas.drawLine(MARGIN, at, MARGIN + CONTENT_WIDTH, at, shape)
    }

    private fun layout(text: String, size: Float, color: Int, face: Typeface, width: Int, align: Layout.Alignment = Layout.Alignment.ALIGN_NORMAL): StaticLayout {
        val paint = TextPaint(Paint.ANTI_ALIAS_FLAG or Paint.SUBPIXEL_TEXT_FLAG).apply {
            textSize = size
            typeface = face
            this.color = color
        }
        return StaticLayout.Builder.obtain(text, 0, text.length, paint, width).setAlignment(align).build()
    }

    private fun draw(text: StaticLayout, x: Float, top: Float) {
        canvas.save()
        canvas.translate(x, top)
        text.draw(canvas)
        canvas.restore()
    }

    private fun font(context: Context, name: String, fallback: Typeface): Typeface =
        runCatching { Typeface.createFromAsset(context.assets, "fonts/$name.ttf") }.getOrDefault(fallback)

    private companion object {
        const val PAGE_WIDTH = 595
        const val PAGE_HEIGHT = 842
        const val MARGIN = 40f
        const val CONTENT_WIDTH = 515
        const val FOOTER_TOP = 796f
        const val BOTTOM = 786f
        const val PADDING = 16f

        const val LABEL_WIDTH = 235
        const val CELL_WIDTH = 29f
        const val GRID_LEFT = MARGIN + LABEL_WIDTH + 10f
        const val VALUE_WIDTH = 64f
        const val PERCENT_WIDTH = 110f
        const val HEADER_TEXT_WIDTH = 360
        const val MIN_ROW = 23f
        const val HEADING_HEIGHT = 24f

        val GREEN = Color.parseColor("#0D4A3A")
        val GOLD = Color.parseColor("#B8913A")
        val GOLD_LIGHT = Color.parseColor("#E3CF98")
        val INK = Color.parseColor("#1D2A25")
        val MUTED = Color.parseColor("#5A6962")
        val MISSED = Color.parseColor("#9AA59F")
        val LINE = Color.parseColor("#D9DEDA")
        val TRACK = Color.parseColor("#E8ECE9")
    }
}
