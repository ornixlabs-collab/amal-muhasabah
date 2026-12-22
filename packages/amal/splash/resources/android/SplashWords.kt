package com.amal.plugins.splash

import android.content.Context
import android.graphics.Color
import android.graphics.Paint
import android.graphics.Typeface
import android.text.Layout
import android.text.StaticLayout
import android.text.TextPaint
import androidx.compose.ui.graphics.drawscope.DrawScope
import androidx.compose.ui.graphics.drawscope.drawIntoCanvas
import androidx.compose.ui.graphics.nativeCanvas

/** Bismillah and the app's name, laid out by Android so both scripts join as they should. */
internal class SplashWords(context: Context) {
    val spoken = "$NAME, লোড হচ্ছে"

    private class Line(val text: String, val size: Float, val top: Float, val color: Int, val face: Typeface)

    private val lines = listOf(
        Line("بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ", 24f, 540f, Color.parseColor("#E9CF8E"), font(context, "Amiri-Regular", Typeface.SERIF)),
        Line(NAME, 42f, 592f, Color.parseColor("#FBF8F0"), font(context, "NotoSansBengali-Bold", Typeface.DEFAULT_BOLD)),
        Line("Amal Muhasabah", 16f, 652f, Color.parseColor("#C9D8D0"), font(context, "NotoSansBengali-Medium", Typeface.DEFAULT)),
    )
    private var laidOutFor = 0f
    private var layouts = emptyList<StaticLayout>()

    /** Placed from the middle of the block, so the lines keep their distances on any phone. */
    fun draw(scope: DrawScope, unit: Float) {
        val width = scope.size.width
        if (laidOutFor != width) {
            layouts = lines.map { layout(it, width.toInt(), unit) }
            laidOutFor = width
        }
        val middle = scope.size.height * BLOCK_MIDDLE / 844f
        scope.drawIntoCanvas { canvas ->
            layouts.forEachIndexed { index, layout ->
                val target = canvas.nativeCanvas
                target.save()
                target.translate(0f, middle + (lines[index].top - BLOCK_MIDDLE) * unit)
                layout.draw(target)
                target.restore()
            }
        }
    }

    private fun layout(line: Line, width: Int, unit: Float): StaticLayout {
        val paint = TextPaint(Paint.ANTI_ALIAS_FLAG).apply {
            textSize = line.size * unit
            typeface = line.face
            color = line.color
        }
        return StaticLayout.Builder.obtain(line.text, 0, line.text.length, paint, width)
            .setAlignment(Layout.Alignment.ALIGN_CENTER)
            .setIncludePad(false)
            .build()
    }

    private fun font(context: Context, name: String, fallback: Typeface): Typeface =
        runCatching { Typeface.createFromAsset(context.assets, "fonts/$name.ttf") }.getOrDefault(fallback)

    private companion object {
        const val NAME = "আমল মুহাসাবাহ"
        const val BLOCK_MIDDLE = 608f
    }
}
