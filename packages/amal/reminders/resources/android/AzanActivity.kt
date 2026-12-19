package com.amal.plugins.reminders

import android.app.Activity
import android.content.Intent
import android.content.res.ColorStateList
import android.graphics.Typeface
import android.graphics.drawable.GradientDrawable
import android.graphics.drawable.RippleDrawable
import android.media.MediaMetadataRetriever
import android.os.Bundle
import android.os.Handler
import android.os.Looper
import android.text.SpannableStringBuilder
import android.text.Spanned
import android.text.style.ImageSpan
import android.util.Log
import android.util.TypedValue
import android.view.Gravity
import android.view.View
import android.view.ViewGroup
import android.view.WindowInsets
import android.view.WindowManager
import android.widget.FrameLayout
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.ScrollView
import android.widget.TextView
import android.window.OnBackInvokedDispatcher
import org.json.JSONObject

/**
 * The full-screen page at a prayer time: that prayer's photo, its time and
 * a hadith while the azan plays, then the dua after the azan. The sound
 * belongs to the notification, so silent mode keeps it quiet and clearing
 * the notification stops it.
 */
class AzanActivity : Activity() {
    private var reminderId: String? = null
    private lateinit var content: AzanContent
    private lateinit var fonts: AlarmFonts
    private val handler = Handler(Looper.getMainLooper())
    private val azanEnded = Runnable { showDua() }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setShowWhenLocked(true)
        setTurnScreenOn(true)
        onBackInvokedDispatcher.registerOnBackInvokedCallback(OnBackInvokedDispatcher.PRIORITY_DEFAULT) {
            act(ReminderNotifier.ACTION_DISMISS)
        }
        fonts = AlarmFonts(this)
        render(intent)
    }

    /** The same azan opened twice (receiver and full-screen intent) is ignored; another replaces it. */
    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        if (intent.getStringExtra(ReminderScheduler.EXTRA_ID) == reminderId) return
        setIntent(intent)
        render(intent)
    }

    override fun onDestroy() {
        handler.removeCallbacks(azanEnded)
        super.onDestroy()
    }

    private fun render(intent: Intent) {
        handler.removeCallbacks(azanEnded)
        content = load(intent) ?: run { finishAndRemoveTask(); return }

        val left = azanEndsAt(intent) - System.currentTimeMillis()
        if (left <= 0) {
            showDua()
            return
        }
        window.addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
        show(azanPage())
        handler.postDelayed(azanEnded, left)
    }

    private fun load(intent: Intent): AzanContent? {
        reminderId = intent.getStringExtra(ReminderScheduler.EXTRA_ID)
        val item = reminderId?.let { ReminderStore.item(this, it) } ?: return null
        return AzanContent(ReminderStore.labels(this).optJSONObject("azan") ?: JSONObject(), item)
    }

    private fun azanEndsAt(intent: Intent): Long {
        val startedAt = intent.getLongExtra(EXTRA_STARTED_AT, System.currentTimeMillis())
        return startedAt + azanLength()
    }

    private fun azanLength(): Long {
        val sound = resources.getIdentifier(if (content.prayer == "fajr") "amal_adhan_fajr" else "amal_adhan", "raw", packageName)
        if (sound == 0) return FALLBACK_LENGTH_MS
        val reader = MediaMetadataRetriever()
        return try {
            resources.openRawResourceFd(sound).use { reader.setDataSource(it.fileDescriptor, it.startOffset, it.length) }
            reader.extractMetadata(MediaMetadataRetriever.METADATA_KEY_DURATION)?.toLongOrNull() ?: FALLBACK_LENGTH_MS
        } catch (e: Exception) {
            Log.w("AmalReminders", "Azan length unknown: ${e.message}")
            FALLBACK_LENGTH_MS
        } finally {
            reader.release()
        }
    }

    private fun act(action: String) {
        reminderId?.let { ReminderActionReceiver.handle(this, action, it) }
        finishAndRemoveTask()
    }

    private fun showDua() {
        handler.removeCallbacks(azanEnded)
        // The phone may go back to sleep now.
        window.clearFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON)
        show(duaPage())
    }

    private fun show(page: View) {
        setContentView(page)
        if (!motionAllowed()) return
        page.alpha = 0f
        page.animate().alpha(1f).setDuration(FADE_MS).start()
    }

    // ---- The two pages ----

    private fun azanPage(): View {
        val theme = content.theme
        val column = column()
        column.addView(text(content.line, 16f, theme.accent, fonts.semiBold))
        column.addView(text(content.name, 42f, AlarmColors.CREAM, fonts.bold))
        column.addView(text(content.time, 88f, AlarmColors.CREAM, fonts.bold).apply { includeFontPadding = false })
        column.addView(text(content.detail, 15f, AlarmColors.CREAM, fonts.medium), wide(top = 8))
        column.addView(View(this), LinearLayout.LayoutParams(MATCH, 0, 1f))
        column.addView(text(content.quote, 15f, AlarmColors.CREAM, fonts.regular, Gravity.CENTER_HORIZONTAL), wide())
        column.addView(text(content.source, 13f, theme.accent, fonts.regular, Gravity.CENTER_HORIZONTAL), wide(top = 4))
        column.addView(mainButton(content.text("stop", "Stop azan")) { act(ReminderNotifier.ACTION_DISMISS) }, wide(top = 20))
        column.addView(laterButton(), wide(top = 12))
        return scene(column, theme.shade, AZAN_SCRIM, AZAN_SCRIM_STOPS)
    }

    private fun duaPage(): View {
        val theme = content.theme
        val column = column()
        column.addView(text("${content.name} · ${content.time}", 18f, theme.accent, fonts.semiBold))
        column.addView(text(content.text("ended", "After the azan"), 32f, AlarmColors.CREAM, fonts.bold), wide(top = 20))

        val dua = LinearLayout(this).apply { orientation = LinearLayout.VERTICAL }
        dua.addView(text(content.duaArabic, 25f, theme.accent, fonts.arabic).apply {
            textDirection = View.TEXT_DIRECTION_RTL
            textAlignment = View.TEXT_ALIGNMENT_VIEW_START
            layoutDirection = View.LAYOUT_DIRECTION_RTL
            setLineSpacing(0f, 1.2f)
        })
        dua.addView(text(content.duaMeaning, 16f, AlarmColors.CREAM, fonts.regular).apply { setLineSpacing(0f, 1.15f) }, wide(top = 16))
        dua.addView(text(content.duaSource, 14f, theme.accent, fonts.regular), wide(top = 8))
        // Scrolls instead of clipping on a short screen or with large text.
        column.addView(ScrollView(this).apply {
            isVerticalScrollBarEnabled = false
            addView(dua)
        }, LinearLayout.LayoutParams(MATCH, 0, 1f).apply { topMargin = dp(16) })

        if (content.canTick) {
            column.addView(mainButton(content.text("prayed", "I have prayed")) { act(ReminderNotifier.ACTION_DONE) }, wide(top = 16))
        } else {
            column.addView(mainButton(content.text("close", "Close")) { act(ReminderNotifier.ACTION_DISMISS) }, wide(top = 16))
        }
        column.addView(laterButton(), wide(top = 12))
        return scene(column, theme.shade, DUA_SCRIM, DUA_SCRIM_STOPS)
    }

    // ---- Pieces ----

    /** The photo at the top, fading into the prayer's colour, with $column over it. */
    private fun scene(column: View, shade: Int, scrim: FloatArray, stops: FloatArray): View {
        val frame = FrameLayout(this).apply { setBackgroundColor(shade) }
        val height = (resources.displayMetrics.widthPixels * PHOTO_RATIO).toInt()
        val photo = resources.getIdentifier("amal_azan_${content.prayer}", "drawable", packageName)
        if (photo != 0) {
            frame.addView(ImageView(this).apply {
                scaleType = ImageView.ScaleType.CENTER_CROP
                importantForAccessibility = View.IMPORTANT_FOR_ACCESSIBILITY_NO
                setImageResource(photo)
            }, FrameLayout.LayoutParams(MATCH, height))
        }
        frame.addView(View(this).apply {
            background = GradientDrawable().apply {
                orientation = GradientDrawable.Orientation.TOP_BOTTOM
                setColors(scrim.map { withAlpha(shade, it) }.toIntArray(), stops)
            }
        }, FrameLayout.LayoutParams(MATCH, height))
        frame.addView(column, FrameLayout.LayoutParams(MATCH, MATCH))
        return frame
    }

    private fun column() = LinearLayout(this).apply {
        orientation = LinearLayout.VERTICAL
        setPadding(dp(28), dp(48), dp(28), dp(36))
        setOnApplyWindowInsetsListener { view, insets ->
            val bars = insets.getInsets(WindowInsets.Type.systemBars() or WindowInsets.Type.displayCutout())
            view.setPadding(bars.left + dp(28), bars.top + dp(28), bars.right + dp(28), bars.bottom + dp(24))
            insets
        }
    }

    private fun text(value: String, sizeSp: Float, color: Int, face: Typeface, align: Int = Gravity.START) =
        TextView(this).apply {
            text = value
            typeface = face
            gravity = align
            setTextColor(color)
            setTextSize(TypedValue.COMPLEX_UNIT_SP, sizeSp)
            visibility = if (value.isBlank()) View.GONE else View.VISIBLE
        }

    private fun mainButton(label: String, onTap: () -> Unit) =
        button(label, 60, 18f, fonts.bold, content.theme.accent, content.theme.shade, onTap)

    /** A soft fill rather than an outline, so the main button stands out. */
    private fun laterButton() =
        button(content.text("later", "Remind me in 10 minutes"), 52, 16f, fonts.semiBold, SOFT_FILL, content.theme.accent) {
            act(ReminderNotifier.ACTION_SNOOZE)
        }.apply {
            val icon = ClockIcon(currentTextColor).apply { setBounds(0, 0, dp(20), dp(20)) }
            contentDescription = text
            text = SpannableStringBuilder("\u00A0  ").append(text).apply {
                setSpan(ImageSpan(icon, ImageSpan.ALIGN_CENTER), 0, 1, Spanned.SPAN_EXCLUSIVE_EXCLUSIVE)
            }
        }

    private fun button(label: String, height: Int, sizeSp: Float, face: Typeface, fill: Int, ink: Int, onTap: () -> Unit) =
        text(label, sizeSp, ink, face, Gravity.CENTER).apply {
            minHeight = dp(height)
            setPadding(dp(20), dp(8), dp(20), dp(8))
            val shape = GradientDrawable().apply {
                cornerRadius = dp(height / 2).toFloat()
                setColor(fill)
            }
            background = RippleDrawable(ColorStateList.valueOf(withAlpha(ink, 0.18f)), shape, null)
            isClickable = true
            isFocusable = true
            setOnClickListener { onTap() }
        }

    private fun wide(top: Int = 0) = LinearLayout.LayoutParams(MATCH, WRAP).apply { topMargin = dp(top) }

    private fun withAlpha(color: Int, alpha: Float): Int = ((alpha * 255).toInt() shl 24) or (color and 0x00FFFFFF)

    private fun dp(value: Int): Int = (value * resources.displayMetrics.density).toInt()

    companion object {
        const val EXTRA_STARTED_AT = "amal_azan_started_at"
        private const val FALLBACK_LENGTH_MS = 4 * 60_000L
        private const val FADE_MS = 450L
        private const val PHOTO_RATIO = 640f / 390f
        private const val SOFT_FILL = 0x1FFFFFFF
        private const val MATCH = ViewGroup.LayoutParams.MATCH_PARENT
        private const val WRAP = ViewGroup.LayoutParams.WRAP_CONTENT

        // How strongly the prayer's colour covers the photo, top to bottom.
        private val AZAN_SCRIM = floatArrayOf(0.64f, 0.64f, 0.08f, 0f, 0.75f, 1f)
        private val AZAN_SCRIM_STOPS = floatArrayOf(0f, 0.33f, 0.58f, 0.72f, 0.89f, 1f)
        private val DUA_SCRIM = floatArrayOf(0.82f, 0.88f, 1f)
        private val DUA_SCRIM_STOPS = floatArrayOf(0f, 0.6f, 1f)
    }
}
