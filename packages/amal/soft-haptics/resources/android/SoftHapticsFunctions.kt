package com.amal.plugins.soft_haptics

import android.content.Context
import android.os.Build
import android.os.VibrationAttributes
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import com.nativephp.mobile.bridge.BridgeFunction
import com.nativephp.mobile.bridge.BridgeResponse

/**
 * Gentle haptics. On Android 11+ phones with haptic primitives (e.g. Pixel)
 * it composes soft ticks at low scale; older phones fall back to the
 * system's predefined tick/click, then to a very short low-amplitude pulse.
 * On Android 13+ it plays as touch feedback, so the system "touch feedback"
 * intensity setting applies.
 */
object SoftHapticsFunctions {

    class Play(private val context: Context) : BridgeFunction {
        override fun execute(parameters: Map<String, Any>): Map<String, Any> {
            val style = parameters["style"] as? String ?: "tick"

            return try {
                val vibrator = vibrator(context)
                if (vibrator == null || !vibrator.hasVibrator()) {
                    return BridgeResponse.success(mapOf("played" to false))
                }

                val effect = composed(vibrator, style) ?: predefined(style) ?: pulse(style)
                play(vibrator, effect)
                BridgeResponse.success(mapOf("played" to true, "style" to style))
            } catch (e: Exception) {
                BridgeResponse.error("HAPTIC_FAILED", e.message ?: "Haptic failed")
            }
        }

        private fun vibrator(context: Context): Vibrator? =
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                (context.getSystemService(Context.VIBRATOR_MANAGER_SERVICE) as? VibratorManager)?.defaultVibrator
            } else {
                @Suppress("DEPRECATION")
                context.getSystemService(Context.VIBRATOR_SERVICE) as? Vibrator
            }

        /** Android 11+: soft primitives at low scale, if the motor supports them. */
        private fun composed(vibrator: Vibrator, style: String): VibrationEffect? {
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.R) return null

            val tick = VibrationEffect.Composition.PRIMITIVE_TICK
            val click = VibrationEffect.Composition.PRIMITIVE_CLICK
            val rise = VibrationEffect.Composition.PRIMITIVE_SLOW_RISE
            val needed = when (style) {
                "success" -> intArrayOf(click, tick)
                "celebrate" -> intArrayOf(rise, tick)
                else -> intArrayOf(tick)
            }
            if (!vibrator.areAllPrimitivesSupported(*needed)) return null

            val composition = VibrationEffect.startComposition()
            when (style) {
                "select" -> composition.addPrimitive(tick, 0.5f)
                "success" -> composition
                    .addPrimitive(click, 0.3f)
                    .addPrimitive(tick, 0.2f, 110)
                "celebrate" -> composition
                    .addPrimitive(rise, 0.35f)
                    .addPrimitive(tick, 0.3f, 60)
                    .addPrimitive(tick, 0.2f, 140)
                else -> composition.addPrimitive(tick, 0.35f)
            }
            return composition.compose()
        }

        /** Android 10: the system's own tick or click. */
        private fun predefined(style: String): VibrationEffect? {
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.Q) return null

            return VibrationEffect.createPredefined(
                if (style == "success" || style == "celebrate") VibrationEffect.EFFECT_CLICK else VibrationEffect.EFFECT_TICK
            )
        }

        /** Android 8–9: a very short, quiet pulse (or two). */
        private fun pulse(style: String): VibrationEffect = when (style) {
            "success", "celebrate" -> VibrationEffect.createWaveform(longArrayOf(0, 14, 110, 10), intArrayOf(0, 60, 0, 40), -1)
            else -> VibrationEffect.createOneShot(10, 50)
        }

        private fun play(vibrator: Vibrator, effect: VibrationEffect) {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
                vibrator.vibrate(effect, VibrationAttributes.createForUsage(VibrationAttributes.USAGE_TOUCH))
            } else {
                vibrator.vibrate(effect)
            }
        }
    }
}
