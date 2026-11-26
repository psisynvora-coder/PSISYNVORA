import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'salah123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Login/alert_error'))
WebUI.verifyTextPresent('Username atau password salah.', false)

Helper.login('admin', 'tidakada99', 'bebas123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Login/alert_error'))

Helper.login('owner', 'admin01', 'Admin@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Login/alert_error'))
WebUI.verifyTextPresent('Peran yang dipilih tidak sesuai dengan hak akses akun Anda.', false)
WebUI.closeBrowser()
